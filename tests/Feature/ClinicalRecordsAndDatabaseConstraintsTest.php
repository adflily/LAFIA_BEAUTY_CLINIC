<?php

namespace Tests\Feature;

use App\Models\MedicalRecord;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\TreatmentRecord;
use App\Models\User;
use Database\Seeders\LafiaClinicSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClinicalRecordsAndDatabaseConstraintsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LafiaClinicSeeder::class);
    }

    public function test_doctor_can_save_medical_record_for_assigned_patient(): void
    {
        $amara = User::where('email', 'amara@lafia.id')->with('doctor')->firstOrFail();

        $reservation = Reservation::query()
            ->whereHas('schedule', fn ($q) => $q->where('id_doctor', $amara->doctor->id_doctor))
            ->whereDoesntHave('medicalRecord')
            ->firstOrFail();

        $response = $this->actingAs($amara)->post("/dokter/rekam-medis/{$reservation->id_reservation}", [
            'tanggal_pemeriksaan' => now()->format('Y-m-d\TH:i'),
            'keluhan' => 'Jerawat meradang di area pipi.',
            'diagnosis' => 'Acne vulgaris derajat sedang.',
            'catatan' => 'Kontrol ulang 2 minggu lagi.',
        ]);

        $response->assertRedirect('/dokter/jadwal');

        $record = MedicalRecord::where('id_reservation', $reservation->id_reservation)->first();
        $this->assertNotNull($record);
        $this->assertSame('Acne vulgaris derajat sedang.', $record->diagnosis);
    }

    public function test_therapist_can_save_treatment_record_for_assigned_client(): void
    {
        $sinta = User::where('email', 'sinta@lafia.id')->with('therapist')->firstOrFail();

        $reservation = Reservation::query()
            ->whereHas('schedule', fn ($q) => $q->where('id_therapist', $sinta->therapist->id_therapist))
            ->whereDoesntHave('treatmentRecord')
            ->firstOrFail();

        $response = $this->actingAs($sinta)->post("/terapis/catatan-tindakan/{$reservation->id_reservation}", [
            'tanggal_treatment' => now()->format('Y-m-d\TH:i'),
            'catatan' => 'Tindakan berjalan lancar, kemerahan ringan di area hidung.',
        ]);

        $response->assertRedirect('/terapis/jadwal');

        $record = TreatmentRecord::where('id_reservation', $reservation->id_reservation)->first();
        $this->assertNotNull($record);
        $this->assertSame('Tindakan berjalan lancar, kemerahan ringan di area hidung.', $record->catatan);
    }

    public function test_postgresql_trigger_rejects_mismatched_profile_role(): void
    {
        $admin = User::where('email', 'admin@lafia.id')->firstOrFail();

        $this->expectException(QueryException::class);

        DB::table('customers')->insert([
            'user_id' => $admin->id_user,
            'alamat' => 'Invalid',
            'tanggal_lahir' => '2000-01-01',
        ]);
    }

    public function test_postgresql_trigger_rejects_incompatible_role_change(): void
    {
        $dokter = User::where('email', 'amara@lafia.id')->firstOrFail();
        $pelangganRole = Role::where('nama_role', Role::PELANGGAN)->firstOrFail();

        $this->expectException(QueryException::class);

        DB::table('users')
            ->where('id_user', $dokter->id_user)
            ->update(['id_role' => $pelangganRole->id_role]);
    }

    public function test_postgresql_check_constraint_rejects_dual_professional_schedule(): void
    {
        $dokter = User::where('email', 'amara@lafia.id')->with('doctor')->firstOrFail();
        $terapis = User::where('email', 'sinta@lafia.id')->with('therapist')->firstOrFail();

        $this->expectException(QueryException::class);

        Schedule::create([
            'id_doctor' => $dokter->doctor->id_doctor,
            'id_therapist' => $terapis->therapist->id_therapist,
            'tanggal' => now()->addDays(5)->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'status' => Schedule::STATUS_TERSEDIA,
        ]);
    }
}
