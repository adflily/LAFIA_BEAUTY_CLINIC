<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Queue;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Treatment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function createReservation(Customer $customer, Treatment $treatment, int $scheduleId): Reservation
    {
        return DB::transaction(function () use ($customer, $treatment, $scheduleId): Reservation {
            /** @var Schedule $schedule */
            $schedule = Schedule::query()
                ->where('id_schedule', $scheduleId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($schedule->status !== Schedule::STATUS_TERSEDIA) {
                throw ValidationException::withMessages([
                    'id_schedule' => 'Jadwal yang dipilih sudah tidak tersedia.',
                ]);
            }

            $slotDate = Carbon::parse($schedule->tanggal)->startOfDay();
            if ($slotDate->lt(Carbon::today())) {
                throw ValidationException::withMessages([
                    'id_schedule' => 'Jadwal yang sudah berlalu tidak dapat dipesan.',
                ]);
            }

            $activeExists = Reservation::query()
                ->where('id_schedule', $schedule->id_schedule)
                ->where('status', '<>', Reservation::STATUS_DIBATALKAN)
                ->exists();

            if ($activeExists) {
                throw ValidationException::withMessages([
                    'id_schedule' => 'Slot jadwal ini sudah dipesan oleh pelanggan lain.',
                ]);
            }

            $reservation = Reservation::create([
                'id_customer' => $customer->id_customer,
                'id_treatment' => $treatment->id_treatment,
                'id_schedule' => $schedule->id_schedule,
                'tanggal_reservasi' => now(),
                'status' => Reservation::STATUS_MENUNGGU_PEMBAYARAN,
                'total_biaya' => $treatment->harga,
            ]);

            $schedule->update(['status' => Schedule::STATUS_PENUH]);

            return $reservation->load(['treatment', 'schedule.doctor.user', 'schedule.therapist.user']);
        });
    }

    public function cancelReservation(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation): Reservation {
            /** @var Reservation $locked */
            $locked = Reservation::query()
                ->where('id_reservation', $reservation->id_reservation)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, [Reservation::STATUS_SELESAI, Reservation::STATUS_DIBATALKAN], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Reservasi yang sudah selesai atau dibatalkan tidak dapat diubah.',
                ]);
            }

            $locked->update(['status' => Reservation::STATUS_DIBATALKAN]);

            /** @var Schedule|null $schedule */
            $schedule = Schedule::query()
                ->where('id_schedule', $locked->id_schedule)
                ->lockForUpdate()
                ->first();

            if ($schedule && $schedule->status === Schedule::STATUS_PENUH) {
                $schedule->update(['status' => Schedule::STATUS_TERSEDIA]);
            }

            $payment = Payment::query()
                ->where('id_reservation', $locked->id_reservation)
                ->lockForUpdate()
                ->first();

            if ($payment) {
                if ($payment->status_pembayaran === Payment::STATUS_LUNAS) {
                    $payment->update(['status_pembayaran' => Payment::STATUS_REFUND]);
                } elseif ($payment->status_pembayaran === Payment::STATUS_MENUNGGU) {
                    $payment->update(['status_pembayaran' => Payment::STATUS_GAGAL]);
                }
            }

            $queue = Queue::query()
                ->where('id_reservation', $locked->id_reservation)
                ->lockForUpdate()
                ->first();

            if ($queue && in_array($queue->status_antrean, [Queue::STATUS_MENUNGGU, Queue::STATUS_DIPANGGIL], true)) {
                $queue->update(['status_antrean' => Queue::STATUS_LEWATI]);
            }

            return $locked->fresh(['treatment', 'schedule', 'queue', 'payment']);
        });
    }

    public function generateQueueForReservation(Reservation $reservation): Queue
    {
        $existing = Queue::query()
            ->where('id_reservation', $reservation->id_reservation)
            ->first();

        if ($existing) {
            return $existing;
        }

        $schedule = $reservation->schedule()->firstOrFail();
        $dateString = Carbon::parse($schedule->tanggal)->toDateString();

        // Kunci per tanggal jadwal agar penomoran antrean A-001, A-002 aman dari race condition.
        $lockKey = crc32('lafia_queue_'.$dateString);
        DB::statement('SELECT pg_advisory_xact_lock(?)', [$lockKey]);

        $existingNumbers = Queue::query()
            ->join('reservations', 'reservations.id_reservation', '=', 'queues.id_reservation')
            ->join('schedules', 'schedules.id_schedule', '=', 'reservations.id_schedule')
            ->whereDate('schedules.tanggal', $dateString)
            ->pluck('queues.nomor_antrean');

        $maxNumber = 0;
        foreach ($existingNumbers as $code) {
            if (preg_match('/(\d+)$/', (string) $code, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $nextCode = sprintf('A-%03d', $maxNumber + 1);

        return Queue::create([
            'id_reservation' => $reservation->id_reservation,
            'nomor_antrean' => $nextCode,
            'status_antrean' => Queue::STATUS_MENUNGGU,
        ]);
    }
}
