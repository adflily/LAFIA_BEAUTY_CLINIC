<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderShipmentController extends Controller
{
    public function index(): Response
    {
        $orders = Order::query()
            ->with(['customer.user', 'items.product', 'payment', 'shipment'])
            ->orderByDesc('id_order')
            ->get()
            ->map(fn (Order $o): array => [
                'id_order' => $o->id_order,
                'pelanggan' => $o->customer?->user?->nama ?? '-',
                'tanggal_label' => Carbon::parse($o->tanggal_order)->locale('id')->translatedFormat('d M'),
                'metode_penerimaan' => $o->metode_penerimaan,
                'metode_label' => $o->metode_penerimaan === Order::METODE_DIKIRIM ? 'Dikirim' : 'Ambil di klinik',
                'total_harga' => (float) $o->total_harga,
                'status_order' => $o->status_order,
                'status_pembayaran' => $o->payment?->status_pembayaran ?? 'menunggu',
                'alamat_pengiriman' => $o->shipment?->alamat_pengiriman,
                'status_pengiriman' => $o->shipment?->status_pengiriman,
                'items' => $o->items->map(fn ($item): array => [
                    'nama_produk' => $item->product?->nama_produk ?? '-',
                    'jumlah' => $item->jumlah,
                    'subtotal' => (float) $item->subtotal,
                ])->values(),
            ])->values();

        $shipments = Shipment::query()
            ->with('order.customer.user')
            ->orderByDesc('id_shipment')
            ->get()
            ->map(fn (Shipment $s): array => [
                'id_shipment' => $s->id_shipment,
                'id_order' => $s->id_order,
                'pelanggan' => $s->order?->customer?->user?->nama ?? '-',
                'alamat_pengiriman' => $s->alamat_pengiriman,
                'status_pengiriman' => $s->status_pengiriman,
            ])->values();

        return Inertia::render('Admin/Orders', [
            'orders' => $orders,
            'shipments' => $shipments,
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status_order' => [
                'required',
                Rule::in([
                    Order::STATUS_SIAP_DIAMBIL,
                    Order::STATUS_DIKIRIM,
                    Order::STATUS_SELESAI,
                    Order::STATUS_DIBATALKAN,
                ]),
            ],
        ]);

        if ($order->status_order === Order::STATUS_MENUNGGU_PEMBAYARAN && $data['status_order'] !== Order::STATUS_DIBATALKAN) {
            return back()->with('error', 'Pesanan yang belum lunas tidak dapat diproses.');
        }

        DB::transaction(function () use ($order, $data): void {
            $order->update(['status_order' => $data['status_order']]);

            if ($data['status_order'] === Order::STATUS_DIKIRIM && $order->shipment) {
                $order->shipment->update(['status_pengiriman' => Shipment::STATUS_DALAM_PENGIRIMAN]);
            }
        });

        return back()->with('success', "Status pesanan #{$order->id_order} diperbarui.");
    }

    public function updateShipmentStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $data = $request->validate([
            'status_pengiriman' => [
                'required',
                Rule::in([
                    Shipment::STATUS_DALAM_PENGIRIMAN,
                    Shipment::STATUS_TERKIRIM,
                    Shipment::STATUS_GAGAL,
                ]),
            ],
        ]);

        DB::transaction(function () use ($shipment, $data): void {
            $shipment->update(['status_pengiriman' => $data['status_pengiriman']]);

            if ($data['status_pengiriman'] === Shipment::STATUS_DALAM_PENGIRIMAN) {
                $shipment->order?->update(['status_order' => Order::STATUS_DIKIRIM]);
            } elseif ($data['status_pengiriman'] === Shipment::STATUS_TERKIRIM) {
                $shipment->order?->update(['status_order' => Order::STATUS_SELESAI]);
            }
        });

        return back()->with('success', "Status pengiriman pesanan #{$shipment->id_order} diperbarui.");
    }
}
