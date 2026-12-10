<?php

namespace App\Services;

use App\Models\Queue;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueService
{
    public function transition(Queue $queue, string $targetStatus): Queue
    {
        return DB::transaction(function () use ($queue, $targetStatus): Queue {
            /** @var Queue $locked */
            $locked = Queue::query()
                ->where('id_queue', $queue->id_queue)
                ->lockForUpdate()
                ->firstOrFail();

            $allowed = match ($locked->status_antrean) {
                Queue::STATUS_MENUNGGU => [Queue::STATUS_DIPANGGIL, Queue::STATUS_DILAYANI, Queue::STATUS_LEWATI],
                Queue::STATUS_DIPANGGIL => [Queue::STATUS_DILAYANI, Queue::STATUS_LEWATI, Queue::STATUS_SELESAI],
                Queue::STATUS_DILAYANI => [Queue::STATUS_SELESAI],
                Queue::STATUS_LEWATI => [Queue::STATUS_MENUNGGU, Queue::STATUS_DIPANGGIL],
                Queue::STATUS_SELESAI => [],
                default => [],
            };

            if (! in_array($targetStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status_antrean' => "Transisi status antrean dari {$locked->status_antrean} ke {$targetStatus} tidak valid.",
                ]);
            }

            $locked->update(['status_antrean' => $targetStatus]);

            if ($targetStatus === Queue::STATUS_SELESAI) {
                Reservation::query()
                    ->where('id_reservation', $locked->id_reservation)
                    ->where('status', '<>', Reservation::STATUS_DIBATALKAN)
                    ->update(['status' => Reservation::STATUS_SELESAI]);
            }

            return $locked->fresh(['reservation']);
        });
    }
}
