<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentGatewayService
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    public function payReservation(
        Reservation $reservation,
        string $metodePembayaran,
        string $sandboxOutcome = 'success',
    ): Payment {
        return DB::transaction(function () use ($reservation, $metodePembayaran, $sandboxOutcome): Payment {
            /** @var Reservation $lockedReservation */
            $lockedReservation = Reservation::query()
                ->where('id_reservation', $reservation->id_reservation)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReservation->status === Reservation::STATUS_DIBATALKAN) {
                throw ValidationException::withMessages([
                    'payment' => 'Reservasi yang sudah dibatalkan tidak dapat dibayar.',
                ]);
            }

            $existing = Payment::query()
                ->where('id_reservation', $lockedReservation->id_reservation)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status_pembayaran === Payment::STATUS_LUNAS) {
                throw ValidationException::withMessages([
                    'payment' => 'Reservasi ini sudah lunas.',
                ]);
            }

            $payment = $existing ?? new Payment([
                'id_reservation' => $lockedReservation->id_reservation,
            ]);

            $payment->jumlah_bayar = $lockedReservation->total_biaya;
            $payment->metode_pembayaran = $metodePembayaran;
            $payment->status_pembayaran = Payment::STATUS_MENUNGGU;
            $payment->save();

            // Pembayaran tunai menunggu verifikasi kasir/petugas klinik di menu Pembayaran.
            if ($metodePembayaran === Payment::METODE_TUNAI) {
                return $payment->fresh();
            }

            // Verifikasi sandbox backend (tidak pernah mempercayai status langsung dari frontend).
            if ($sandboxOutcome === 'fail') {
                return $this->markAsFailed($payment);
            }

            return $this->markAsPaid($payment);
        });
    }

    public function payOrder(
        Order $order,
        string $metodePembayaran,
        string $sandboxOutcome = 'success',
    ): Payment {
        return DB::transaction(function () use ($order, $metodePembayaran, $sandboxOutcome): Payment {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id_order', $order->id_order)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status_order === Order::STATUS_DIBATALKAN) {
                throw ValidationException::withMessages([
                    'payment' => 'Pesanan yang sudah dibatalkan tidak dapat dibayar.',
                ]);
            }

            $existing = Payment::query()
                ->where('id_order', $lockedOrder->id_order)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status_pembayaran === Payment::STATUS_LUNAS) {
                throw ValidationException::withMessages([
                    'payment' => 'Pesanan ini sudah lunas.',
                ]);
            }

            $payment = $existing ?? new Payment([
                'id_order' => $lockedOrder->id_order,
            ]);

            $payment->jumlah_bayar = $lockedOrder->total_harga;
            $payment->metode_pembayaran = $metodePembayaran;
            $payment->status_pembayaran = Payment::STATUS_MENUNGGU;
            $payment->save();

            if ($metodePembayaran === Payment::METODE_TUNAI) {
                return $payment->fresh();
            }

            if ($sandboxOutcome === 'fail') {
                return $this->markAsFailed($payment);
            }

            return $this->markAsPaid($payment);
        });
    }

    public function markAsPaid(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()
                ->where('id_payment', $payment->id_payment)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_pembayaran === Payment::STATUS_LUNAS) {
                return $locked;
            }

            if ($locked->status_pembayaran === Payment::STATUS_REFUND) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran yang sudah direfund tidak dapat ditandai lunas.',
                ]);
            }

            if ($locked->id_reservation !== null) {
                /** @var Reservation $reservation */
                $reservation = Reservation::query()
                    ->where('id_reservation', $locked->id_reservation)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($reservation->status === Reservation::STATUS_DIBATALKAN) {
                    throw ValidationException::withMessages([
                        'payment' => 'Reservasi sudah dibatalkan sehingga tidak dapat dikonfirmasi.',
                    ]);
                }

                $schedule = Schedule::query()
                    ->where('id_schedule', $reservation->id_schedule)
                    ->lockForUpdate()
                    ->first();

                if ($schedule) {
                    $schedule->update(['status' => Schedule::STATUS_PENUH]);
                }

                $reservation->update(['status' => Reservation::STATUS_TERKONFIRMASI]);
                $locked->update(['status_pembayaran' => Payment::STATUS_LUNAS]);

                // CATATAN IMPLEMENTASI #4: buat baris queues setelah pembayaran reservasi terverifikasi.
                $this->reservationService->generateQueueForReservation($reservation);

                return $locked->fresh();
            }

            if ($locked->id_order !== null) {
                /** @var Order $order */
                $order = Order::query()
                    ->with('items.product')
                    ->where('id_order', $locked->id_order)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->status_order === Order::STATUS_DIBATALKAN) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pesanan sudah dibatalkan.',
                    ]);
                }

                $items = $order->items->sortBy('id_product');
                $productIds = $items->pluck('id_product')->all();
                $inventories = Inventory::query()
                    ->whereIn('id_product', $productIds)
                    ->orderBy('id_product')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_product');

                // CATATAN IMPLEMENTASI #3: perbarui stok hanya setelah pembayaran berhasil.
                foreach ($items as $item) {
                    /** @var Inventory|null $inventory */
                    $inventory = $inventories->get($item->id_product);
                    if (! $inventory || $inventory->jumlah_stok < $item->jumlah) {
                        $productName = $item->product?->nama_produk ?? 'Produk';
                        throw ValidationException::withMessages([
                            'payment' => "Stok {$productName} tidak mencukupi untuk menyelesaikan pembayaran.",
                        ]);
                    }
                    $inventory->decrement('jumlah_stok', $item->jumlah);
                }

                $order->update(['status_order' => Order::STATUS_DIPROSES]);
                $locked->update(['status_pembayaran' => Payment::STATUS_LUNAS]);

                return $locked->fresh();
            }

            return $locked;
        });
    }

    public function markAsFailed(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()
                ->where('id_payment', $payment->id_payment)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_pembayaran === Payment::STATUS_LUNAS) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran yang sudah lunas tidak dapat ditandai gagal.',
                ]);
            }

            $locked->update(['status_pembayaran' => Payment::STATUS_GAGAL]);

            return $locked->fresh();
        });
    }

    public function refundPayment(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()
                ->where('id_payment', $payment->id_payment)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_pembayaran !== Payment::STATUS_LUNAS) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran berstatus lunas yang dapat direfund.',
                ]);
            }

            $locked->update(['status_pembayaran' => Payment::STATUS_REFUND]);

            if ($locked->id_reservation !== null) {
                $reservation = Reservation::query()
                    ->where('id_reservation', $locked->id_reservation)
                    ->lockForUpdate()
                    ->first();

                if ($reservation && $reservation->status === Reservation::STATUS_TERKONFIRMASI) {
                    $reservation->update(['status' => Reservation::STATUS_DIBATALKAN]);
                    $schedule = Schedule::query()
                        ->where('id_schedule', $reservation->id_schedule)
                        ->lockForUpdate()
                        ->first();
                    if ($schedule && $schedule->status === Schedule::STATUS_PENUH) {
                        $schedule->update(['status' => Schedule::STATUS_TERSEDIA]);
                    }
                }
            }

            if ($locked->id_order !== null) {
                $order = Order::query()
                    ->with('items')
                    ->where('id_order', $locked->id_order)
                    ->lockForUpdate()
                    ->first();

                if ($order && in_array($order->status_order, [Order::STATUS_DIPROSES, Order::STATUS_SIAP_DIAMBIL], true)) {
                    $productIds = $order->items->pluck('id_product')->sort()->values()->all();
                    $inventories = Inventory::query()
                        ->whereIn('id_product', $productIds)
                        ->orderBy('id_product')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id_product');

                    foreach ($order->items as $item) {
                        $inventory = $inventories->get($item->id_product);
                        if ($inventory) {
                            $inventory->increment('jumlah_stok', $item->jumlah);
                        }
                    }

                    $order->update(['status_order' => Order::STATUS_DIBATALKAN]);
                }
            }

            return $locked->fresh();
        });
    }
}
