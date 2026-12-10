<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Reservation;
use App\Models\Treatment;
use App\Models\User;
use Database\Seeders\LafiaClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LafiaClinicSeeder::class);
    }

    public function test_guest_auth_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Auth/Login'));
        $this->get('/register')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Auth/Register'));
    }

    public function test_all_customer_pages_render(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->with('customer')->firstOrFail();
        $treatment = Treatment::firstOrFail();
        $pendingRes = Reservation::where('id_customer', $nadia->customer->id_customer)
            ->where('status', Reservation::STATUS_MENUNGGU_PEMBAYARAN)
            ->firstOrFail();
        $order = Order::where('id_customer', $nadia->customer->id_customer)->firstOrFail();

        $this->actingAs($nadia)->get('/treatments')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/Treatments'));
        $this->actingAs($nadia)->get("/treatments/{$treatment->id_treatment}/schedules")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/SelectSchedule'));
        $this->actingAs($nadia)->get("/reservations/{$pendingRes->id_reservation}/pay")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/PayReservation'));
        $this->actingAs($nadia)->get('/reservations')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/Reservations'));
        $this->actingAs($nadia)->get('/products')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/Products'));
        $this->actingAs($nadia)->get('/cart')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/Cart'));
        $this->actingAs($nadia)->get('/orders')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/Orders'));
        $this->actingAs($nadia)->get('/profile')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Customer/Profile'));
        $this->actingAs($nadia)->get("/orders/{$order->id_order}/pay")->assertRedirect('/orders');
    }

    public function test_all_admin_pages_render(): void
    {
        $admin = User::where('email', 'admin@lafia.id')->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Dashboard'));
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Users'));
        $this->actingAs($admin)->get('/admin/treatments')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Treatments'));
        $this->actingAs($admin)->get('/admin/schedules')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Schedules'));
        $this->actingAs($admin)->get('/admin/reservations')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Reservations'));
        $this->actingAs($admin)->get('/admin/products')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Products'));
        $this->actingAs($admin)->get('/admin/orders')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Orders'));
        $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Payments'));
    }

    public function test_doctor_and_therapist_pages_render(): void
    {
        $amara = User::where('email', 'amara@lafia.id')->with('doctor')->firstOrFail();
        $docRes = Reservation::whereHas('schedule', fn ($q) => $q->where('id_doctor', $amara->doctor->id_doctor))->firstOrFail();

        $this->actingAs($amara)->get('/dokter/jadwal')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Doctor/Schedule'));
        $this->actingAs($amara)->get('/dokter/rekam-medis')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Doctor/MedicalRecordList'));
        $this->actingAs($amara)->get("/dokter/rekam-medis/{$docRes->id_reservation}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Doctor/MedicalRecordForm'));

        $sinta = User::where('email', 'sinta@lafia.id')->with('therapist')->firstOrFail();
        $therRes = Reservation::whereHas('schedule', fn ($q) => $q->where('id_therapist', $sinta->therapist->id_therapist))->firstOrFail();

        $this->actingAs($sinta)->get('/terapis/jadwal')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Therapist/Schedule'));
        $this->actingAs($sinta)->get('/terapis/catatan-tindakan')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Therapist/TreatmentRecordList'));
        $this->actingAs($sinta)->get("/terapis/catatan-tindakan/{$therRes->id_reservation}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Therapist/TreatmentRecordForm'));
    }
}
