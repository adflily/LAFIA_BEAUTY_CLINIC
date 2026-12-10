<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Treatment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TreatmentController extends Controller
{
    public function index(): Response
    {
        $treatments = Treatment::query()
            ->withCount('reservations')
            ->orderBy('id_treatment')
            ->get()
            ->map(fn (Treatment $t): array => [
                'id_treatment' => $t->id_treatment,
                'nama_treatment' => $t->nama_treatment,
                'deskripsi' => $t->deskripsi ?? '',
                'harga' => (float) $t->harga,
                'reservations_count' => $t->reservations_count,
            ])->values();

        return Inertia::render('Admin/Treatments', [
            'treatments' => $treatments,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_treatment' => ['required', 'string', 'max:120', 'unique:treatments,nama_treatment'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'numeric', 'min:0'],
        ]);

        Treatment::create([
            'nama_treatment' => trim($data['nama_treatment']),
            'deskripsi' => $data['deskripsi'] ? trim($data['deskripsi']) : null,
            'harga' => $data['harga'],
        ]);

        return back()->with('success', 'Layanan treatment berhasil ditambahkan.');
    }

    public function update(Request $request, Treatment $treatment): RedirectResponse
    {
        $data = $request->validate([
            'nama_treatment' => [
                'required',
                'string',
                'max:120',
                Rule::unique('treatments', 'nama_treatment')->ignore($treatment->id_treatment, 'id_treatment'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'numeric', 'min:0'],
        ]);

        $treatment->update([
            'nama_treatment' => trim($data['nama_treatment']),
            'deskripsi' => $data['deskripsi'] ? trim($data['deskripsi']) : null,
            'harga' => $data['harga'],
        ]);

        return back()->with('success', "Treatment {$treatment->nama_treatment} berhasil diperbarui.");
    }

    public function destroy(Treatment $treatment): RedirectResponse
    {
        if ($treatment->reservations()->exists()) {
            return back()->with('error', 'Treatment yang sudah memiliki riwayat reservasi tidak dapat dihapus.');
        }

        $treatment->delete();

        return back()->with('success', 'Treatment berhasil dihapus.');
    }
}
