<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Queue;
use App\Models\Reservation;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $today = Carbon::today();
        $todayDate = $today->toDateString();

        $todayReservations = Reservation::query()
            ->with([
                'customer.user',
                'treatment',
                'schedule.doctor.user',
                'schedule.therapist.user',
                'queue',
            ])
            ->whereHas('schedule', fn ($q) => $q->whereDate('tanggal', $todayDate))
            ->where('status', '<>', Reservation::STATUS_DIBATALKAN)
            ->get();

        $todayQueues = $todayReservations
            ->filter(fn (Reservation $r): bool => $r->queue !== null)
            ->sortBy(fn (Reservation $r): string => (string) $r->schedule?->jam_mulai)
            ->values();

        $waitingQueues = $todayQueues->filter(
            fn (Reservation $r): bool => $r->queue?->status_antrean === Queue::STATUS_MENUNGGU
        );

        $ordersInProcess = Order::query()
            ->where('status_order', Order::STATUS_DIPROSES)
            ->count();

        $lowStockItems = Inventory::query()
            ->with('product')
            ->whereColumn('jumlah_stok', '<=', 'stok_minimum')
            ->orderBy('jumlah_stok')
            ->get()
            ->map(fn (Inventory $inv): array => [
                'id_inventory' => $inv->id_inventory,
                'id_product' => $inv->id_product,
                'nama_produk' => $inv->product?->nama_produk ?? '-',
                'jumlah_stok' => $inv->jumlah_stok,
                'stok_minimum' => $inv->stok_minimum,
                'keterangan' => $inv->stockStatus(),
            ])->values();

        return Inertia::render('Admin/Dashboard', [
            'todayLabel' => $today->copy()->locale('id')->translatedFormat('l, d F Y'),
            'stats' => [
                'todayReservations' => $todayReservations->count(),
                'todayCompleted' => $todayReservations->where('status', Reservation::STATUS_SELESAI)->count(),
                'waitingQueueCount' => $waitingQueues->count(),
                'nextWaitingNumber' => $waitingQueues->first()?->queue?->nomor_antrean,
                'ordersInProcess' => $ordersInProcess,
                'lowStockCount' => $lowStockItems->count(),
            ],
            'todayQueues' => $todayQueues->map(fn (Reservation $r): array => [
                'id_queue' => $r->queue->id_queue,
                'id_reservation' => $r->id_reservation,
                'nomor_antrean' => $r->queue->nomor_antrean,
                'pelanggan' => $r->customer?->user?->nama ?? '-',
                'treatment' => $r->treatment?->nama_treatment ?? '-',
                'tenaga_klinik' => $r->schedule?->practitionerName() ?? '-',
                'jam' => $r->schedule ? substr((string) $r->schedule->jam_mulai, 0, 5) : '-',
                'status_antrean' => $r->queue->status_antrean,
            ])->values(),
            'lowStockItems' => $lowStockItems,
        ]);
    }
}
