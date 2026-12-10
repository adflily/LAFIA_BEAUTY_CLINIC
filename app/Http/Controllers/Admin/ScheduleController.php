<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\Therapist;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(): Response
    {
        $schedules = Schedule::query()
            ->with(['doctor.user', 'therapist.user'])
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn (Schedule $s): array => [
                'id_schedule' => $s->id_schedule,
                'id_doctor' => $s->id_doctor,
                'id_therapist' => $s->id_therapist,
                'tanggal' => Carbon::parse($s->tanggal)->toDateString(),
                'tanggal_label' => Carbon::parse($s->tanggal)->locale('id')->translatedFormat('d M'),
                'jam_mulai' => substr((string) $s->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $s->jam_selesai, 0, 5),
                'tenaga_nama' => $s->practitionerName(),
                'peran' => $s->practitionerType(),
                'status' => $s->status,
            ])->values();

        $doctors = Doctor::query()
            ->with('user')
            ->orderBy('id_doctor')
            ->get()
            ->map(fn (Doctor $d): array => [
                'id' => $d->id_doctor,
                'nama' => $d->user?->nama ?? '-',
                'detail' => $d->spesialisasi,
            ])->values();

        $therapists = Therapist::query()
            ->with('user')
            ->orderBy('id_therapist')
            ->get()
            ->map(fn (Therapist $t): array => [
                'id' => $t->id_therapist,
                'nama' => $t->user?->nama ?? '-',
                'detail' => $t->keahlian,
            ])->values();

        return Inertia::render('Admin/Schedules', [
            'schedules' => $schedules,
            'doctors' => $doctors,
            'therapists' => $therapists,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis_tenaga' => ['required', Rule::in(['Dokter', 'Terapis'])],
            'tenaga_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ], [
            'jam_selesai.after' => 'Jam selesai harus lebih besar daripada jam mulai.',
        ]);

        $column = $data['jenis_tenaga'] === 'Dokter' ? 'id_doctor' : 'id_therapist';
        if ($data['jenis_tenaga'] === 'Dokter') {
            Doctor::findOrFail($data['tenaga_id']);
        } else {
            Therapist::findOrFail($data['tenaga_id']);
        }

        $startTime = $data['jam_mulai'].':00';
        $endTime = $data['jam_selesai'].':00';

        $overlap = Schedule::query()
            ->where($column, $data['tenaga_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->where('status', '<>', Schedule::STATUS_TIDAK_AKTIF)
            ->where('jam_mulai', '<', $endTime)
            ->where('jam_selesai', '>', $startTime)
            ->exists();

        if ($overlap) {
            return back()->withErrors([
                'jam_mulai' => 'Slot waktu bentrok dengan jadwal aktif tenaga klinik yang sama.',
            ]);
        }

        Schedule::create([
            'id_doctor' => $data['jenis_tenaga'] === 'Dokter' ? (int) $data['tenaga_id'] : null,
            'id_therapist' => $data['jenis_tenaga'] === 'Terapis' ? (int) $data['tenaga_id'] : null,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $startTime,
            'jam_selesai' => $endTime,
            'status' => Schedule::STATUS_TERSEDIA,
        ]);

        return back()->with('success', 'Slot jadwal praktik berhasil disimpan.');
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                Schedule::STATUS_TERSEDIA,
                Schedule::STATUS_PENUH,
                Schedule::STATUS_TIDAK_AKTIF,
            ])],
        ]);

        if (
            $data['status'] === Schedule::STATUS_TERSEDIA
            && $schedule->activeReservation()->exists()
        ) {
            return back()->withErrors([
                'status' => 'Slot tidak dapat dibuka kembali karena masih terikat reservasi aktif.',
            ]);
        }

        $schedule->update(['status' => $data['status']]);

        return back()->with('success', 'Status jadwal berhasil diperbarui.');
    }
}
