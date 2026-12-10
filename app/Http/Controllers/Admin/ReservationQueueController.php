<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\Reservation;
use App\Services\QueueService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReservationQueueController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService,
        private readonly ReservationService $reservationService,
    ) {}

    public function index(): Response
    {
        $todayDate = Carbon::today()->toDateString();

        $todayQueues = Queue::query()
            ->with([
                'reservation.customer.user',
                'reservation.treatment',
                'reservation.schedule.doctor.user',
                'reservation.schedule.therapist.user',
            ])
            ->whereHas('reservation.schedule', fn ($q) => $q->whereDate('tanggal', $todayDate))
            ->get()
            ->sortBy(fn (Queue $q): string => (string) $q->reservation?->schedule?->jam_mulai)
            ->map(fn (Queue $q): array => [
                'id_queue' => $q->id_queue,
                'id_reservation' => $q->id_reservation,
                'nomor_antrean' => $q->nomor_antrean,
                'pelanggan' => $q->reservation?->customer?->user?->nama ?? '-',
                'treatment' => $q->reservation?->treatment?->nama_treatment ?? '-',
                'tenaga_klinik' => $q->reservation?->schedule?->practitionerName() ?? '-',
                'jam' => $q->reservation?->schedule ? substr((string) $q->reservation->schedule->jam_mulai, 0, 5) : '-',
                'status_antrean' => $q->status_antrean,
            ])->values();

        $reservations = Reservation::query()
            ->with(['customer.user', 'treatment', 'schedule.doctor.user', 'schedule.therapist.user', 'queue'])
            ->orderByDesc('id_reservation')
            ->get()
            ->map(function (Reservation $r): array {
                $slotDate = $r->schedule ? Carbon::parse($r->schedule->tanggal)->locale('id') : null;

                return [
                    'id_reservation' => $r->id_reservation,
                    'pelanggan' => $r->customer?->user?->nama ?? '-',
                    'treatment' => $r->treatment?->nama_treatment ?? '-',
                    'jadwal_label' => $slotDate
                        ? $slotDate->translatedFormat('d M').', '.substr((string) $r->schedule->jam_mulai, 0, 5)
                        : '-',
                    'total_biaya' => (float) $r->total_biaya,
                    'status' => $r->status,
                    'id_queue' => $r->queue?->id_queue,
                    'nomor_antrean' => $r->queue?->nomor_antrean,
                    'status_antrean' => $r->queue?->status_antrean,
                ];
            })->values();

        return Inertia::render('Admin/Reservations', [
            'todayQueues' => $todayQueues,
            'reservations' => $reservations,
        ]);
    }

    public function transitionQueue(Request $request, Queue $queue): RedirectResponse
    {
        $data = $request->validate([
            'status_antrean' => [
                'required',
                Rule::in([
                    Queue::STATUS_MENUNGGU,
                    Queue::STATUS_DIPANGGIL,
                    Queue::STATUS_DILAYANI,
                    Queue::STATUS_SELESAI,
                    Queue::STATUS_LEWATI,
                ]),
            ],
        ]);

        $updated = $this->queueService->transition($queue, $data['status_antrean']);

        return back()->with('success', "Status antrean {$updated->nomor_antrean} diperbarui menjadi {$updated->status_antrean}.");
    }

    public function completeReservation(Reservation $reservation): RedirectResponse
    {
        if ($reservation->queue) {
            $this->queueService->transition($reservation->queue, Queue::STATUS_SELESAI);
        } else {
            $reservation->update(['status' => Reservation::STATUS_SELESAI]);
        }

        return back()->with('success', "Reservasi #{$reservation->id_reservation} ditandai selesai.");
    }

    public function cancelReservation(Reservation $reservation): RedirectResponse
    {
        $this->reservationService->cancelReservation($reservation);

        return back()->with('success', "Reservasi #{$reservation->id_reservation} dibatalkan.");
    }
}
