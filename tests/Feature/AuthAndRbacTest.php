<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\LafiaClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LafiaClinicSeeder::class);
    }

    public function test_customer_registration_creates_user_and_customer_profile(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Sari Wulandari',
            'email' => 'sari.simulasi@email.com',
            'no_telepon' => '081234000999',
            'password' => 'password123',
            'tanggal_lahir' => '2000-06-15',
            'alamat' => 'Jl. Perintis Kemerdekaan No. 10, Makassar',
        ]);

        $response->assertRedirect('/treatments');
        $this->assertAuthenticated();

        $user = User::where('email', 'sari.simulasi@email.com')->with(['role', 'customer'])->first();
        $this->assertNotNull($user);
        $this->assertSame(Role::PELANGGAN, $user->role->nama_role);
        $this->assertNotNull($user->customer);
        $this->assertSame('Jl. Perintis Kemerdekaan No. 10, Makassar', $user->customer->alamat);
    }

    public function test_login_redirects_each_role_to_appropriate_workspace(): void
    {
        $cases = [
            ['nadia@email.com', '/treatments'],
            ['admin@lafia.id', '/admin/dashboard'],
            ['petugas@lafia.id', '/admin/dashboard'],
            ['amara@lafia.id', '/dokter/jadwal'],
            ['sinta@lafia.id', '/terapis/jadwal'],
        ];

        foreach ($cases as [$email, $expectedPath]) {
            $response = $this->post('/login', [
                'email' => $email,
                'password' => 'password123',
            ]);

            $response->assertRedirect($expectedPath);
            $this->post('/logout');
        }
    }

    public function test_customer_cannot_access_staff_or_clinical_routes(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();

        $this->actingAs($nadia)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($nadia)->get('/admin/users')->assertForbidden();
        $this->actingAs($nadia)->get('/dokter/jadwal')->assertForbidden();
        $this->actingAs($nadia)->get('/terapis/jadwal')->assertForbidden();
    }

    public function test_petugas_klinik_cannot_access_admin_only_master_routes_or_manage_doctors(): void
    {
        $petugas = User::where('email', 'petugas@lafia.id')->firstOrFail();
        $dokterRole = Role::where('nama_role', Role::DOKTER)->firstOrFail();

        $this->actingAs($petugas)->get('/admin/dashboard')->assertOk();
        $this->actingAs($petugas)->get('/admin/reservations')->assertOk();
        $this->actingAs($petugas)->get('/admin/users')->assertOk();

        $this->actingAs($petugas)->get('/admin/treatments')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/schedules')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/products')->assertForbidden();

        $this->actingAs($petugas)->post('/admin/users', [
            'id_role' => $dokterRole->id_role,
            'nama' => 'dr. Baru',
            'email' => 'baru@lafia.id',
            'no_telepon' => '081111111',
            'password' => 'password123',
            'spesialisasi' => 'Dermatology',
        ])->assertForbidden();
    }

    public function test_doctor_cannot_access_another_doctors_medical_record(): void
    {
        $amara = User::where('email', 'amara@lafia.id')->with('doctor')->firstOrFail();
        $bima = User::where('email', 'bima@lafia.id')->with('doctor')->firstOrFail();

        $bimaReservation = Reservation::query()
            ->whereHas('schedule', fn ($q) => $q->where('id_doctor', $bima->doctor->id_doctor))
            ->firstOrFail();

        $this->actingAs($amara)
            ->get("/dokter/rekam-medis/{$bimaReservation->id_reservation}")
            ->assertForbidden();
    }

    public function test_therapist_cannot_access_doctor_medical_records(): void
    {
        $sinta = User::where('email', 'sinta@lafia.id')->firstOrFail();
        $amaraReservation = Reservation::query()
            ->whereHas('schedule', fn ($q) => $q->whereNotNull('id_doctor'))
            ->firstOrFail();

        $this->actingAs($sinta)
            ->get("/dokter/rekam-medis/{$amaraReservation->id_reservation}")
            ->assertForbidden();
    }

    public function test_customer_cannot_pay_or_cancel_another_customers_reservation(): void
    {
        $nadia = User::where('email', 'nadia@email.com')->firstOrFail();
        $maya = User::where('email', 'maya@email.com')->with('customer')->firstOrFail();

        $mayaReservation = Reservation::where('id_customer', $maya->customer->id_customer)->firstOrFail();

        $this->actingAs($nadia)
            ->get("/reservations/{$mayaReservation->id_reservation}/pay")
            ->assertForbidden();

        $this->actingAs($nadia)
            ->post("/reservations/{$mayaReservation->id_reservation}/cancel")
            ->assertForbidden();
    }
}
