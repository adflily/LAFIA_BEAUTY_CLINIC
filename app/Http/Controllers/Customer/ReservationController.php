<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Treatment;
use App\Services\PaymentGatewayService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
        private readonly PaymentGatewayService $paymentGatewayService,
    ) {}

    public function index(Request $request): Response
    {
        $customer = $request->user()->customer()->firstOrFail();

        $reservations = Reservation::query()
            ->with([
                'treatment',
                'schedule.doctor.user',
                'schedule.therapist.user',
                'queue',
                'payment',
                'medicalRecord',
                'treatmentRecord',
            ])
            ->where('id_customer', $customer->id_customer)
            ->orderByDesc('id_reservation')
            ->get();

        $activeQueueReservation = $reservations
            ->filter(fn (Reservation $r): bool => $r->queue !== null
                && $r->status === Reservation::STATUS_TERKONFIRMASI
                && in_array($r->queue->status_antrean, ['menunggu', 'dipanggil', 'dilayani'], true))
            ->sortBy(fn (Reservation $r): string => optional($r->schedule?->tanggal)->format('Y-m-d').' '.$r->schedule?->jam_mulai)
            ->first();

        $activeQueue = null;
        if ($activeQueueReservation && $activeQueueReservation->queue && $activeQueueReservation->schedule) {
            $slotDate = Carbon::parse($activeQueueReservation->schedule->tanggal)->locale('id');
            $activeQueue = [
                'id_reservation' => $activeQueueReservation->id_reservation,
                'nomor_antrean' => $activeQueueReservation->queue->nomor_antrean,
                'status_antrean' => $activeQueueReservation->queue->status_antrean,
                'tanggal_label' => $slotDate->translatedFormat('D, d M'),
                'treatment' => $activeQueueReservation->treatment?->nama_treatment,
                'jam' => substr((string) $activeQueueReservation->schedule->jam_mulai, 0, 5)
                    .' – '.substr((string) $activeQueueReservation->schedule->jam_selesai, 0, 5),
                'tenaga_nama' => $activeQueueReservation->schedule->practitionerName(),
            ];
        }

        return Inertia::render('Customer/Reservations', [
            'activeQueue' => $activeQueue,
            'reservations' => $reservations->map(function (Reservation $r): array {
                $slotDate = $r->schedule ? Carbon::parse($r->schedule->tanggal)->locale('id') : null;

                return [
                    'id_reservation' => $r->id_reservation,
                    'treatment' => $r->treatment?->nama_treatment,
                    'tanggal_label' => $slotDate ? $slotDate->translatedFormat('d M') : '-',
                    'jam' => $r->schedule ? substr((string) $r->schedule->jam_mulai, 0, 5) : '-',
                    'tenaga_nama' => $r->schedule?->practitionerName() ?? '-',
                    'total_biaya' => (float) $r->total_biaya,
                    'status' => $r->status,
                    'nomor_antrean' => $r->queue?->nomor_antrean,
                    'status_antrean' => $r->queue?->status_antrean,
                    'status_pembayaran' => $r->payment?->status_pembayaran,
                    'metode_pembayaran' => $r->payment?->metode_pembayaran,
                    'visit_summary' => $r->status === Reservation::STATUS_SELESAI ? [
                        'diagnosis' => $r->medicalRecord?->diagnosis,
                        'keluhan' => $r->medicalRecord?->keluhan,
                        'catatan_dokter' => $r->medicalRecord?->catatan,
                        'catatan_terapis' => $r->treatmentRecord?->catatan,
                    ] : null,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_treatment' => ['required', 'integer', 'exists:treatments,id_treatment'],
            'id_schedule' => ['required', 'integer', 'exists:schedules,id_schedule'],
        ]);

        $customer = $request->user()->customer()->firstOrFail();
        $treatment = Treatment::findOrFail($data['id_treatment']);

        $reservation = $this->reservationService->createReservation(
            $customer,
            $treatment,
            (int) $data['id_schedule'],
        );

        return redirect()
            ->route('customer.reservations.pay.show', $reservation)
            ->with('success', 'Slot jadwal berhasil dikunci. Silakan selesaikan pembayaran.');
    }

    public function showPay(Request $request, Reservation $reservation): Response|RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrFail();

        if ($reservation->id_customer !== $customer->id_customer) {
            abort(403, 'Anda tidak dapat mengakses reservasi milik pelanggan lain.');
        }

        $reservation->load(['treatment', 'schedule.doctor.user', 'schedule.therapist.user', 'payment']);

        if ($reservation->status === Reservation::STATUS_TERKONFIRMASI) {
            return redirect()->route('customer.reservations.index')
                ->with('info', 'Reservasi ini sudah terkonfirmasi.');
        }

        $slotDate = $reservation->schedule ? Carbon::parse($reservation->schedule->tanggal)->locale('id') : null;

        return Inertia::render('Customer/PayReservation', [
            'reservation' => [
                'id_reservation' => $reservation->id_reservation,
                'status' => $reservation->status,
                'total_biaya' => (float) $reservation->total_biaya,
                'treatment' => $reservation->treatment?->nama_treatment,
                'jadwal_label' => $slotDate
                    ? $slotDate->translatedFormat('d M').', '.substr((string) $reservation->schedule->jam_mulai, 0, 5)
                    : '-',
                'tenaga_nama' => $reservation->schedule?->practitionerName() ?? '-',
                'tenaga_peran' => $reservation->schedule?->practitionerType() ?? 'Tenaga klinik',
                'payment_status' => $reservation->payment?->status_pembayaran,
                'payment_method' => $reservation->payment?->metode_pembayaran,
            ],
        ]);
    }

    public function processPay(Request $request, Reservation $reservation): RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrFail();

        if ($reservation->id_customer !== $customer->id_customer) {
            abort(403, 'Anda tidak dapat membayar reservasi milik pelanggan lain.');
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

        $payment = $this->paymentGatewayService->payReservation(
            $reservation,
            $data['metode_pembayaran'],
            $data['sandbox_outcome'] ?? 'success',
        );

        if ($payment->status_pembayaran === Payment::STATUS_LUNAS) {
            $queue = $reservation->fresh('queue')?->queue;

            return redirect()
                ->route('customer.reservations.index')
                ->with('success', "Pembayaran lunas! Nomor antrean Anda: {$queue?->nomor_antrean}.");
        }

        if ($payment->status_pembayaran === Payment::STATUS_MENUNGGU) {
            return redirect()
                ->route('customer.reservations.index')
                ->with('info', 'Permintaan pembayaran tunai dicatat. Silakan lakukan pembayaran di kasir klinik untuk aktivasi nomor antrean.');
        }

        return back()->with('error', 'Simulasi pembayaran gagal di Payment Gateway Sandbox. Silakan coba kembali.');
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrFail();

        if ($reservation->id_customer !== $customer->id_customer) {
            abort(403, 'Anda tidak dapat membatalkan reservasi milik pelanggan lain.');
        }

        $this->reservationService->cancelReservation($reservation);

        return redirect()
            ->route('customer.reservations.index')
            ->with('success', "Reservasi #{$reservation->id_reservation} berhasil dibatalkan.");
    }
}
