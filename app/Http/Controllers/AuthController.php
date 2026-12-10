<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user()->loadMissing('role');

            return redirect($user->homePath());
        }

        return Inertia::render('Auth/Login', [
            'demoAccounts' => [
                ['label' => 'Pelanggan (Nadia Putri)', 'email' => 'nadia@email.com', 'password' => 'password123', 'role' => 'Pelanggan'],
                ['label' => 'Admin LAFIÀ', 'email' => 'admin@lafia.id', 'password' => 'password123', 'role' => 'Admin'],
                ['label' => 'Petugas Klinik (Putri)', 'email' => 'petugas@lafia.id', 'password' => 'password123', 'role' => 'Petugas Klinik'],
                ['label' => 'Dokter (dr. Amara Dewi)', 'email' => 'amara@lafia.id', 'password' => 'password123', 'role' => 'Dokter'],
                ['label' => 'Terapis (Sinta Lestari)', 'email' => 'sinta@lafia.id', 'password' => 'password123', 'role' => 'Terapis'],
            ],
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt(['email' => mb_strtolower(trim($credentials['email'])), 'password' => $credentials['password']])) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user()->loadMissing('role');

        return redirect()->intended($user->homePath());
    }

    public function showRegister(): Response|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user()->loadMissing('role');

            return redirect($user->homePath());
        }

        return Inertia::render('Auth/Register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
        ]);

        $user = DB::transaction(function () use ($data): User {
            $role = Role::query()->where('nama_role', Role::PELANGGAN)->firstOrFail();

            $user = User::create([
                'id_role' => $role->id_role,
                'nama' => trim($data['nama']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'no_telepon' => trim($data['no_telepon']),
            ]);

            Customer::create([
                'user_id' => $user->id_user,
                'alamat' => trim($data['alamat']),
                'tanggal_lahir' => $data['tanggal_lahir'],
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/treatments')->with('success', 'Akun berhasil dibuat. Selamat datang di LAFIÀ Beauty Clinic.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
