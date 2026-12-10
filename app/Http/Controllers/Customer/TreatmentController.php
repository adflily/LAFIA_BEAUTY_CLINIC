<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Treatment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TreatmentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $treatments = Treatment::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama_treatment', 'ilike', "%{$search}%")
                        ->orWhere('deskripsi', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('id_treatment')
            ->get()
            ->map(fn (Treatment $t): array => [
                'id_treatment' => $t->id_treatment,
                'nama_treatment' => $t->nama_treatment,
                'deskripsi' => $t->deskripsi,
                'harga' => (float) $t->harga,
            ]);

        return Inertia::render('Customer/Treatments', [
            'treatments' => $treatments,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function schedules(Treatment $treatment): Response
    {
        $today = Carbon::today();
        $maxDate = $today->copy()->addDays(14);

        $schedules = Schedule::query()
            ->with(['doctor.user', 'therapist.user'])
            ->whereDate('tanggal', '>=', $today->toDateString())
            ->whereDate('tanggal', '<=', $maxDate->toDateString())
            ->where('status', '<>', Schedule::STATUS_TIDAK_AKTIF)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $dates = $schedules
            ->groupBy(fn (Schedule $s): string => Carbon::parse($s->tanggal)->toDateString())
            ->map(function ($items, string $date): array {
                $carbonDate = Carbon::parse($date)->locale('id');

                return [
                    'date' => $date,
                    'shortLabel' => $carbonDate->translatedFormat('D, d M'),
                    'fullLabel' => $carbonDate->translatedFormat('D, d M Y'),
                    'slots' => $items->map(fn (Schedule $s): array => [
                        'id_schedule' => $s->id_schedule,
                        'tanggal' => $date,
                        'jam_mulai' => substr((string) $s->jam_mulai, 0, 5),
                        'jam_selesai' => substr((string) $s->jam_selesai, 0, 5),
                        'status' => $s->status,
                        'tenaga_nama' => $s->practitionerName(),
                        'tenaga_peran' => $s->practitionerType(),
                        'tenaga_keahlian' => $s->practitionerSpecialty(),
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('Customer/SelectSchedule', [
            'treatment' => [
                'id_treatment' => $treatment->id_treatment,
                'nama_treatment' => $treatment->nama_treatment,
                'deskripsi' => $treatment->deskripsi,
                'harga' => (float) $treatment->harga,
            ],
            'dates' => $dates,
        ]);
    }
}
