<?php

namespace App\Http\Controllers\Therapist;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\TreatmentRecord;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TherapistController extends Controller
{
    public function schedule(Request $request): Response
    {
        $therapist = $request->user()->therapist()->with('user')->firstOrFail();
        $today = Carbon::today();
        $todayDate = $today->toDateString();

        $todayReservations = Reservation::query()
            ->with(['customer.user', 'treatment', 'schedule', 'queue', 'treatmentRecord'])
            ->whereHas('schedule', fn ($q) => $q
                ->where('id_therapist', $therapist->id_therapist)
                ->whereDate('tanggal', $todayDate))
            ->where('status', '<>', Reservation::STATUS_DIBATALKAN)
            ->get()
            ->sortBy(fn (Reservation $r): string => (string) $r->schedule?->jam_mulai)
            ->values();

        $upcomingSlots = Schedule::query()
            ->where('id_therapist', $therapist->id_therapist)
            ->whereDate('tanggal', '>', $todayDate)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn (Schedule $s): array => [
                'id_schedule' => $s->id_schedule,
                'tanggal_label' => Carbon::parse($s->tanggal)->locale('id')->translatedFormat('d M Y'),
                'jam' => substr((string) $s->jam_mulai, 0, 5).' – '.substr((string) $s->jam_selesai, 0, 5),
                'status' => $s->status,
            ])->values();

        return Inertia::render('Therapist/Schedule', [
            'therapist' => [
                'nama' => $therapist->user?->nama,
                'keahlian' => $therapist->keahlian,
            ],
            'todayLabel' => $today->copy()->locale('id')->translatedFormat('l, d F Y'),
            'todayClients' => $todayReservations->map(fn (Reservation $r): array => [
                'id_reservation' => $r->id_reservation,
                'jam' => $r->schedule
                    ? substr((string) $r->schedule->jam_mulai, 0, 5).' – '.substr((string) $r->schedule->jam_selesai, 0, 5)
                    : '-',
                'pasien' => $r->customer?->user?->nama ?? '-',
                'treatment' => $r->treatment?->nama_treatment ?? '-',
                'nomor_antrean' => $r->queue?->nomor_antrean ?? '-',
                'status_antrean' => $r->queue?->status_antrean ?? $r->status,
                'has_record' => $r->treatmentRecord !== null,
            ])->values(),
            'upcomingSlots' => $upcomingSlots,
        ]);
    }

    public function recordsIndex(Request $request): Response
    {
        $therapist = $request->user()->therapist()->firstOrFail();

        $reservations = Reservation::query()
            ->with(['customer.user', 'treatment', 'schedule', 'queue', 'treatmentRecord'])
            ->whereHas('schedule', fn ($q) => $q->where('id_therapist', $therapist->id_therapist))
            ->where('status', '<>', Reservation::STATUS_DIBATALKAN)
            ->orderByDesc('id_reservation')
            ->get()
            ->map(fn (Reservation $r): array => [
                'id_reservation' => $r->id_reservation,
                'pasien' => $r->customer?->user?->nama ?? '-',
                'treatment' => $r->treatment?->nama_treatment ?? '-',
                'tanggal_label' => $r->schedule
                    ? Carbon::parse($r->schedule->tanggal)->locale('id')->translatedFormat('d M Y')
                        .' · '.substr((string) $r->schedule->jam_mulai, 0, 5)
                    : '-',
                'nomor_antrean' => $r->queue?->nomor_antrean ?? '-',
                'has_record' => $r->treatmentRecord !== null,
                'catatan' => $r->treatmentRecord?->catatan,
            ])->values();

        return Inertia::render('Therapist/TreatmentRecordList', [
            'reservations' => $reservations,
        ]);
    }

    public function showRecord(Request $request, Reservation $reservation): Response
    {
        $therapist = $request->user()->therapist()->firstOrFail();
        $reservation->load(['customer.user', 'treatment', 'schedule', 'queue', 'treatmentRecord']);

        if ($reservation->schedule?->id_therapist !== $therapist->id_therapist) {
            abort(403, 'Anda hanya dapat mengakses catatan tindakan pada jadwal kerja Anda.');
        }

        $previousRecords = TreatmentRecord::query()
            ->with('reservation.treatment')
            ->where('id_reservation', '<>', $reservation->id_reservation)
            ->whereHas('reservation', fn ($q) => $q->where('id_customer', $reservation->id_customer))
            ->orderByDesc('tanggal_treatment')
            ->get()
            ->map(fn (TreatmentRecord $tr): array => [
                'id_treatment_record' => $tr->id_treatment_record,
                'tanggal_label' => Carbon::parse($tr->tanggal_treatment)->locale('id')->translatedFormat('d M Y'),
                'treatment' => $tr->reservation?->treatment?->nama_treatment ?? '-',
                'catatan' => $tr->catatan ?? '-',
            ])->values();

        $slotDate = $reservation->schedule ? Carbon::parse($reservation->schedule->tanggal)->locale('id') : null;

        return Inertia::render('Therapist/TreatmentRecordForm', [
            'reservation' => [
                'id_reservation' => $reservation->id_reservation,
                'pasien' => $reservation->customer?->user?->nama ?? '-',
                'treatment' => $reservation->treatment?->nama_treatment ?? '-',
                'jadwal_label' => $slotDate
                    ? $slotDate->translatedFormat('d M').', '.substr((string) $reservation->schedule->jam_mulai, 0, 5)
                    : '-',
                'nomor_antrean' => $reservation->queue?->nomor_antrean ?? '-',
            ],
            'record' => [
                'tanggal_treatment' => $reservation->treatmentRecord
                    ? Carbon::parse($reservation->treatmentRecord->tanggal_treatment)->format('Y-m-d\TH:i')
                    : now()->format('Y-m-d\TH:i'),
                'catatan' => $reservation->treatmentRecord?->catatan ?? '',
            ],
            'previousRecords' => $previousRecords,
        ]);
    }

    public function storeRecord(Request $request, Reservation $reservation): RedirectResponse
    {
        $therapist = $request->user()->therapist()->firstOrFail();
        $reservation->load('schedule');

        if ($reservation->schedule?->id_therapist !== $therapist->id_therapist) {
            abort(403, 'Anda hanya dapat mengisi catatan tindakan pada jadwal kerja Anda.');
        }

        $data = $request->validate([
            'tanggal_treatment' => ['required', 'date'],
            'catatan' => ['required', 'string', 'max:2000'],
        ], [
            'catatan.required' => 'Catatan tindakan wajib diisi.',
        ]);

        TreatmentRecord::updateOrCreate(
            ['id_reservation' => $reservation->id_reservation],
            [
                'tanggal_treatment' => $data['tanggal_treatment'],
                'catatan' => trim($data['catatan']),
            ],
        );

        return redirect()
            ->route('terapis.jadwal')
            ->with('success', "Catatan tindakan Reservasi #{$reservation->id_reservation} berhasil disimpan.");
    }
}
