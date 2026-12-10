<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayService $paymentGatewayService,
    ) {}

    public function index(): Response
    {
        $payments = Payment::query()
            ->with(['reservation.customer.user', 'order.customer.user'])
            ->orderByDesc('id_payment')
            ->get()
            ->map(function (Payment $p): array {
                $forLabel = $p->id_reservation !== null
                    ? "Reservasi #{$p->id_reservation}"
                    : "Pesanan #{$p->id_order}";
                $customerName = $p->id_reservation !== null
                    ? ($p->reservation?->customer?->user?->nama ?? '-')
                    : ($p->order?->customer?->user?->nama ?? '-');

                return [
                    'id_payment' => $p->id_payment,
                    'untuk' => $forLabel,
                    'pelanggan' => $customerName,
                    'metode_pembayaran' => $p->metode_pembayaran,
                    'jumlah_bayar' => (float) $p->jumlah_bayar,
                    'status_pembayaran' => $p->status_pembayaran,
                ];
            })->values();

        return Inertia::render('Admin/Payments', [
            'payments' => $payments,
        ]);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'status_pembayaran' => ['required', Rule::in([Payment::STATUS_LUNAS, Payment::STATUS_GAGAL])],
        ]);

        if ($data['status_pembayaran'] === Payment::STATUS_LUNAS) {
            $this->paymentGatewayService->markAsPaid($payment);

            return back()->with('success', "Pembayaran #{$payment->id_payment} ditandai lunas.");
        }

        $this->paymentGatewayService->markAsFailed($payment);

        return back()->with('success', "Pembayaran #{$payment->id_payment} ditandai gagal.");
    }

    public function refund(Payment $payment): RedirectResponse
    {
        $this->paymentGatewayService->refundPayment($payment);

        return back()->with('success', "Pembayaran #{$payment->id_payment} berhasil direfund.");
    }
}
