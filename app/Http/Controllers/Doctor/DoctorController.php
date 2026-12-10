<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Reservation;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    public function schedule(Request $request): Response
    {
        $doctor = $request->user()->doctor()->with('user')->firstOrFail();
        $today = Carbon::today();
        $todayDate = $today->toDateString();

        $todayReservations = Reservation::query()
            ->with(['customer.user', 'treatment', 'schedule', 'queue', 'medicalRecord'])
            ->whereHas('schedule', fn ($q) => $q
                ->where('id_doctor', $doctor->id_doctor)
                ->whereDate('tanggal', $todayDate))
            ->where('status', '<>', Reservation::STATUS_DIBATALKAN)
            ->get()
            ->sortBy(fn (Reservation $r): string => (string) $r->schedule?->jam_mulai)
            ->values();

        $upcomingSlots = Schedule::query()
            ->where('id_doctor', $doctor->id_doctor)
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

        return Inertia::render('Doctor/Schedule', [
            'doctor' => [
                'nama' => $doctor->user?->nama,
                'spesialisasi' => $doctor->spesialisasi,
            ],
            'todayLabel' => $today->copy()->locale('id')->translatedFormat('l, d F Y'),
            'todayPatients' => $todayReservations->map(fn (Reservation $r): array => [
                'id_reservation' => $r->id_reservation,
                'jam' => $r->schedule
                    ? substr((string) $r->schedule->jam_mulai, 0, 5).' – '.substr((string) $r->schedule->jam_selesai, 0, 5)
                    : '-',
                'pasien' => $r->customer?->user?->nama ?? '-',
                'treatment' => $r->treatment?->nama_treatment ?? '-',
                'nomor_antrean' => $r->queue?->nomor_antrean ?? '-',
                'status_antrean' => $r->queue?->status_antrean ?? $r->status,
                'has_record' => $r->medicalRecord !== null,
            ])->values(),
            'upcomingSlots' => $upcomingSlots,
        ]);
    }

    public function recordsIndex(Request $request): Response
    {
        $doctor = $request->user()->doctor()->firstOrFail();

        $reservations = Reservation::query()
            ->with(['customer.user', 'treatment', 'schedule', 'queue', 'medicalRecord'])
            ->whereHas('schedule', fn ($q) => $q->where('id_doctor', $doctor->id_doctor))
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
                'has_record' => $r->medicalRecord !== null,
                'diagnosis' => $r->medicalRecord?->diagnosis,
            ])->values();

        return Inertia::render('Doctor/MedicalRecordList', [
            'reservations' => $reservations,
        ]);
    }

    public function showRecord(Request $request, Reservation $reservation): Response
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $reservation->load(['customer.user', 'treatment', 'schedule', 'queue', 'medicalRecord']);

        if ($reservation->schedule?->id_doctor !== $doctor->id_doctor) {
            abort(403, 'Anda hanya dapat mengakses rekam medis pasien pada jadwal praktik Anda.');
        }

        $previousRecords = MedicalRecord::query()
            ->with(['reservation.treatment', 'reservation.schedule'])
            ->where('id_reservation', '<>', $reservation->id_reservation)
            ->whereHas('reservation', fn ($q) => $q->where('id_customer', $reservation->id_customer))
            ->orderByDesc('tanggal_pemeriksaan')
            ->get()
            ->map(fn (MedicalRecord $mr): array => [
                'id_record' => $mr->id_record,
                'tanggal_label' => Carbon::parse($mr->tanggal_pemeriksaan)->locale('id')->translatedFormat('d M Y'),
                'diagnosis' => $mr->diagnosis,
                'catatan' => $mr->catatan ?? $mr->keluhan,
            ])->values();

        $slotDate = $reservation->schedule ? Carbon::parse($reservation->schedule->tanggal)->locale('id') : null;

        return Inertia::render('Doctor/MedicalRecordForm', [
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
                'tanggal_pemeriksaan' => $reservation->medicalRecord
                    ? Carbon::parse($reservation->medicalRecord->tanggal_pemeriksaan)->format('Y-m-d\TH:i')
                    : now()->format('Y-m-d\TH:i'),
                'keluhan' => $reservation->medicalRecord?->keluhan ?? '',
                'diagnosis' => $reservation->medicalRecord?->diagnosis ?? '',
                'catatan' => $reservation->medicalRecord?->catatan ?? '',
            ],
            'previousRecords' => $previousRecords,
        ]);
    }

    public function storeRecord(Request $request, Reservation $reservation): RedirectResponse
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $reservation->load('schedule');

        if ($reservation->schedule?->id_doctor !== $doctor->id_doctor) {
            abort(403, 'Anda hanya dapat mengisi rekam medis pasien pada jadwal praktik Anda.');
        }

        $data = $request->validate([
            'tanggal_pemeriksaan' => ['required', 'date'],
            'keluhan' => ['required', 'string', 'max:2000'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'keluhan.required' => 'Keluhan pasien wajib diisi.',
            'diagnosis.required' => 'Diagnosis wajib diisi.',
        ]);

        MedicalRecord::updateOrCreate(
            ['id_reservation' => $reservation->id_reservation],
            [
                'tanggal_pemeriksaan' => $data['tanggal_pemeriksaan'],
                'keluhan' => trim($data['keluhan']),
                'diagnosis' => trim($data['diagnosis']),
                'catatan' => $data['catatan'] ? trim($data['catatan']) : null,
            ],
        );

        return redirect()
            ->route('dokter.jadwal')
            ->with('success', "Rekam medis Reservasi #{$reservation->id_reservation} berhasil disimpan.");
    }
}
