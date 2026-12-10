<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Queue;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Treatment;
use App\Models\User;
use Database\Seeders\LafiaClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationQueuePaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LafiaClinicSeeder::class);
    }

    public function test_customer_booking_locks_slot_and_prevents_double_booking(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();
        $maya = User::where('email', 'maya@email.com')->firstOrFail();
        $treatment = Treatment::firstOrFail();
        $slot = Schedule::where('status', Schedule::STATUS_TERSEDIA)
            ->whereDate('tanggal', '>=', today())
            ->firstOrFail();

        $response = $this->actingAs($nadia)->post('/reservations', [
            'id_treatment' => $treatment->id_treatment,
            'id_schedule' => $slot->id_schedule,
        ]);

        $reservation = Reservation::query()
            ->where('id_schedule', $slot->id_schedule)
            ->where('status', Reservation::STATUS_MENUNGGU_PEMBAYARAN)
            ->firstOrFail();

        $response->assertRedirect("/reservations/{$reservation->id_reservation}/pay");
        $this->assertSame(Schedule::STATUS_PENUH, $slot->fresh()->status);
        $this->assertEquals((float) $treatment->harga, (float) $reservation->total_biaya);

        // Pelanggan kedua mencoba memesan slot yang sama -> harus ditolak.
        $secondAttempt = $this->actingAs($maya)->post('/reservations', [
            'id_treatment' => $treatment->id_treatment,
            'id_schedule' => $slot->id_schedule,
        ]);

        $secondAttempt->assertSessionHasErrors('id_schedule');
    }

    public function test_sandbox_payment_success_confirms_reservation_and_generates_queue(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();
        $treatment = Treatment::where('nama_treatment', 'Chemical Peeling')->firstOrFail();
        $slot = Schedule::where('status', Schedule::STATUS_TERSEDIA)
            ->whereDate('tanggal', '>=', today())
            ->firstOrFail();

        $this->actingAs($nadia)->post('/reservations', [
            'id_treatment' => $treatment->id_treatment,
            'id_schedule' => $slot->id_schedule,
        ]);

        $reservation = Reservation::where('id_schedule', $slot->id_schedule)
            ->where('status', Reservation::STATUS_MENUNGGU_PEMBAYARAN)
            ->firstOrFail();

        // Simulasi gagal terlebih dahulu -> tidak boleh mengonfirmasi atau membuat antrean
        $this->actingAs($nadia)->post("/reservations/{$reservation->id_reservation}/pay", [
            'metode_pembayaran' => Payment::METODE_QRIS,
            'sandbox_outcome' => 'fail',
        ]);

        $this->assertSame(Reservation::STATUS_MENUNGGU_PEMBAYARAN, $reservation->fresh()->status);
        $this->assertNull($reservation->fresh()->queue);

        // Simulasi berhasil -> status lunas, reservasi terkonfirmasi, nomor antrean terbuat
        $payResponse = $this->actingAs($nadia)->post("/reservations/{$reservation->id_reservation}/pay", [
            'metode_pembayaran' => Payment::METODE_QRIS,
            'sandbox_outcome' => 'success',
        ]);

        $payResponse->assertRedirect('/reservations');
        $fresh = $reservation->fresh(['payment', 'queue']);
        $this->assertSame(Reservation::STATUS_TERKONFIRMASI, $fresh->status);
        $this->assertSame(Payment::STATUS_LUNAS, $fresh->payment->status_pembayaran);
        $this->assertNotNull($fresh->queue);
        $this->assertMatchesRegularExpression('/^A-\d{3}$/', $fresh->queue->nomor_antrean);
    }

    public function test_cancelling_reservation_releases_schedule_for_rebooking(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();
        $maya = User::where('email', 'maya@email.com')->firstOrFail();
        $treatment = Treatment::firstOrFail();
        $slot = Schedule::where('status', Schedule::STATUS_TERSEDIA)
            ->whereDate('tanggal', '>=', today())
            ->firstOrFail();

        $this->actingAs($nadia)->post('/reservations', [
            'id_treatment' => $treatment->id_treatment,
            'id_schedule' => $slot->id_schedule,
        ]);

        $reservation = Reservation::where('id_schedule', $slot->id_schedule)
            ->where('status', Reservation::STATUS_MENUNGGU_PEMBAYARAN)
            ->firstOrFail();

        $this->actingAs($nadia)->post("/reservations/{$reservation->id_reservation}/cancel");

        $this->assertSame(Reservation::STATUS_DIBATALKAN, $reservation->fresh()->status);
        $this->assertSame(Schedule::STATUS_TERSEDIA, $slot->fresh()->status);

        // Karena partial unique index uq_reservations_active_schedule mengizinkan re-booking slot dibatalkan:
        $this->actingAs($maya)->post('/reservations', [
            'id_treatment' => $treatment->id_treatment,
            'id_schedule' => $slot->id_schedule,
        ])->assertRedirect();

        $this->assertSame(Schedule::STATUS_PENUH, $slot->fresh()->status);
    }

    public function test_queue_lifecycle_completion_marks_reservation_selesai(): void
    {
        $petugas = User::where('email', 'petugas@lafia.id')->firstOrFail();
        $queue = Queue::where('status_antrean', Queue::STATUS_MENUNGGU)->firstOrFail();

        $this->actingAs($petugas)->post("/admin/queues/{$queue->id_queue}/transition", [
            'status_antrean' => Queue::STATUS_DIPANGGIL,
        ])->assertRedirect();
        $this->assertSame(Queue::STATUS_DIPANGGIL, $queue->fresh()->status_antrean);

        $this->actingAs($petugas)->post("/admin/queues/{$queue->id_queue}/transition", [
            'status_antrean' => Queue::STATUS_DILAYANI,
        ])->assertRedirect();
        $this->assertSame(Queue::STATUS_DILAYANI, $queue->fresh()->status_antrean);

        $this->actingAs($petugas)->post("/admin/queues/{$queue->id_queue}/transition", [
            'status_antrean' => Queue::STATUS_SELESAI,
        ])->assertRedirect();

        $fresh = $queue->fresh('reservation');
        $this->assertSame(Queue::STATUS_SELESAI, $fresh->status_antrean);
        $this->assertSame(Reservation::STATUS_SELESAI, $fresh->reservation->status);
    }
}
