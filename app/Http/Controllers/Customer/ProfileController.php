<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('customer');

        return Inertia::render('Customer/Profile', [
            'profile' => [
                'nama' => $user->nama,
                'email' => $user->email,
                'no_telepon' => $user->no_telepon,
                'tanggal_lahir' => optional($user->customer?->tanggal_lahir)->format('Y-m-d'),
                'alamat' => $user->customer?->alamat ?? '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user()->load('customer');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id_user, 'id_user')],
            'no_telepon' => ['required', 'string', 'max:20'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        DB::transaction(function () use ($user, $data): void {
            $userUpdate = [
                'nama' => trim($data['nama']),
                'email' => mb_strtolower(trim($data['email'])),
                'no_telepon' => trim($data['no_telepon']),
            ];

            if (! empty($data['password'])) {
                $userUpdate['password'] = Hash::make($data['password']);
            }

            $user->update($userUpdate);

            $user->customer()->update([
                'alamat' => trim($data['alamat']),
                'tanggal_lahir' => $data['tanggal_lahir'],
            ]);
        });

        return back()->with('success', 'Perubahan profil berhasil disimpan.');
    }
}
