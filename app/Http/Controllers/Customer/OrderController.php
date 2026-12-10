<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentGatewayService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentGatewayService $paymentGatewayService,
    ) {}

    public function index(Request $request): Response
    {
        $customer = $request->user()->customer()->firstOrFail();

        $orders = Order::query()
            ->with(['items.product', 'payment', 'shipment'])
            ->where('id_customer', $customer->id_customer)
            ->orderByDesc('id_order')
            ->get()
            ->map(function (Order $o): array {
                return [
                    'id_order' => $o->id_order,
                    'tanggal_label' => Carbon::parse($o->tanggal_order)->locale('id')->translatedFormat('d M'),
                    'metode_penerimaan' => $o->metode_penerimaan,
                    'metode_label' => $o->metode_penerimaan === Order::METODE_DIKIRIM ? 'Dikirim' : 'Ambil di klinik',
                    'total_harga' => (float) $o->total_harga,
                    'status_order' => $o->status_order,
                    'status_pembayaran' => $o->payment?->status_pembayaran ?? 'menunggu',
                    'metode_pembayaran' => $o->payment?->metode_pembayaran,
                    'status_pengiriman' => $o->shipment?->status_pengiriman,
                    'alamat_pengiriman' => $o->shipment?->alamat_pengiriman,
                    'items' => $o->items->map(fn ($item): array => [
                        'id_order_item' => $item->id_order_item,
                        'nama_produk' => $item->product?->nama_produk ?? '-',
                        'jumlah' => $item->jumlah,
                        'harga_satuan' => (float) $item->harga_satuan,
                        'subtotal' => (float) $item->subtotal,
                    ])->values(),
                ];
            })->values();

        return Inertia::render('Customer/Orders', [
            'orders' => $orders,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'metode_penerimaan' => ['required', Rule::in([Order::METODE_DIKIRIM, Order::METODE_AMBIL_DI_KLINIK])],
            'alamat_pengiriman' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = $request->user()->customer()->firstOrFail();
        $cart = $request->session()->get('cart', []);
        $items = [];
        foreach (is_array($cart) ? $cart : [] as $productId => $qty) {
            $items[] = [
                'id_product' => (int) $productId,
                'jumlah' => (int) $qty,
            ];
        }

        $order = $this->orderService->createOrderFromItems(
            $customer,
            $items,
            $data['metode_penerimaan'],
            $data['alamat_pengiriman'] ?? null,
        );

        $request->session()->forget('cart');

        return redirect()
            ->route('customer.orders.pay.show', $order)
            ->with('success', "Pesanan #{$order->id_order} dibuat. Silakan lanjutkan pembayaran.");
    }

    public function showPay(Request $request, Order $order): Response|RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrFail();

        if ($order->id_customer !== $customer->id_customer) {
            abort(403, 'Anda tidak dapat mengakses pesanan milik pelanggan lain.');
        }

        $order->load(['items.product', 'payment', 'shipment']);

        if ($order->payment?->status_pembayaran === Payment::STATUS_LUNAS) {
            return redirect()->route('customer.orders.index')
                ->with('info', "Pesanan #{$order->id_order} sudah lunas.");
        }

        return Inertia::render('Customer/PayOrder', [
            'order' => [
                'id_order' => $order->id_order,
                'status_order' => $order->status_order,
                'metode_penerimaan' => $order->metode_penerimaan,
                'metode_label' => $order->metode_penerimaan === Order::METODE_DIKIRIM ? 'Dikirim' : 'Ambil di klinik',
                'alamat_pengiriman' => $order->shipment?->alamat_pengiriman,
                'total_harga' => (float) $order->total_harga,
                'payment_status' => $order->payment?->status_pembayaran,
                'items' => $order->items->map(fn ($item): array => [
                    'nama_produk' => $item->product?->nama_produk ?? '-',
                    'jumlah' => $item->jumlah,
                    'subtotal' => (float) $item->subtotal,
                ])->values(),
            ],
        ]);
    }

    public function processPay(Request $request, Order $order): RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrFail();

        if ($order->id_customer !== $customer->id_customer) {
            abort(403, 'Anda tidak dapat membayar pesanan milik pelanggan lain.');
        }

        $data = $request->validate([
            'metode_pembayaran' => [
                'required',
                Rule::in([
                    Payment::METODE_QRIS,
                    Payment::METODE_TRANSFER,
                    Payment::METODE_KARTU_DEBIT,
                    Payment::METODE_TUNAI,
                ]),
            ],
            'sandbox_outcome' => ['nullable', Rule::in(['success', 'fail'])],
        ]);

        $payment = $this->paymentGatewayService->payOrder(
            $order,
            $data['metode_pembayaran'],
            $data['sandbox_outcome'] ?? 'success',
        );

        if ($payment->status_pembayaran === Payment::STATUS_LUNAS) {
            return redirect()
                ->route('customer.orders.index')
                ->with('success', "Pembayaran Pesanan #{$order->id_order} lunas dan sedang diproses.");
        }

        if ($payment->status_pembayaran === Payment::STATUS_MENUNGGU) {
            return redirect()
                ->route('customer.orders.index')
                ->with('info', 'Tagihan tunai tercatat. Silakan lakukan pembayaran di kasir klinik.');
        }

        return back()->with('error', 'Simulasi pembayaran gagal di Payment Gateway Sandbox. Silakan coba kembali.');
    }
}
