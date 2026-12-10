<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\Therapist;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $request->user()->loadMissing('role');
        $isPetugasOnly = $actor->hasRole(Role::PETUGAS_KLINIK) && ! $actor->hasRole(Role::ADMIN);

        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $rolesQuery = Role::query()->orderBy('id_role');
        if ($isPetugasOnly) {
            $rolesQuery->where('nama_role', Role::PELANGGAN);
        }
        $roles = $rolesQuery->get();

        $users = User::query()
            ->with(['role', 'customer', 'doctor', 'therapist'])
            ->when($isPetugasOnly, fn ($q) => $q->whereHas('role', fn ($r) => $r->where('nama_role', Role::PELANGGAN)))
            ->when(! $isPetugasOnly && $roleFilter !== '', fn ($q) => $q->whereHas('role', fn ($r) => $r->where('nama_role', $roleFilter)))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('id_user')
            ->get()
            ->map(function (User $u): array {
                $roleName = $u->role?->nama_role;
                $detail = match ($roleName) {
                    Role::DOKTER => $u->doctor?->spesialisasi ?? '-',
                    Role::TERAPIS => $u->therapist?->keahlian ?? '-',
                    default => '-',
                };

                return [
                    'id_user' => $u->id_user,
                    'id_role' => $u->id_role,
                    'nama' => $u->nama,
                    'email' => $u->email,
                    'no_telepon' => $u->no_telepon,
                    'nama_role' => $roleName,
                    'detail' => $detail,
                    'spesialisasi' => $u->doctor?->spesialisasi ?? '',
                    'keahlian' => $u->therapist?->keahlian ?? '',
                    'alamat' => $u->customer?->alamat ?? '',
                    'tanggal_lahir' => optional($u->customer?->tanggal_lahir)->format('Y-m-d') ?? '',
                ];
            })->values();

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'roles' => $roles->map(fn (Role $r): array => [
                'id_role' => $r->id_role,
                'nama_role' => $r->nama_role,
            ])->values(),
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
            ],
            'canManageAllRoles' => ! $isPetugasOnly,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user()->loadMissing('role');
        $isPetugasOnly = $actor->hasRole(Role::PETUGAS_KLINIK) && ! $actor->hasRole(Role::ADMIN);

        $data = $request->validate([
            'id_role' => ['required', 'integer', 'exists:roles,id_role'],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'keahlian' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
        ]);

        $role = Role::findOrFail($data['id_role']);
        if ($isPetugasOnly && $role->nama_role !== Role::PELANGGAN) {
            abort(403, 'Petugas Klinik hanya dapat menambahkan data Pelanggan.');
        }

        if ($role->nama_role === Role::DOKTER && blank($data['spesialisasi'] ?? null)) {
            return back()->withErrors(['spesialisasi' => 'Spesialisasi wajib diisi untuk Dokter.']);
        }
        if ($role->nama_role === Role::TERAPIS && blank($data['keahlian'] ?? null)) {
            return back()->withErrors(['keahlian' => 'Keahlian wajib diisi untuk Terapis.']);
        }
        if ($role->nama_role === Role::PELANGGAN && (blank($data['alamat'] ?? null) || blank($data['tanggal_lahir'] ?? null))) {
            return back()->withErrors(['alamat' => 'Alamat dan tanggal lahir wajib diisi untuk Pelanggan.']);
        }

        DB::transaction(function () use ($data, $role): void {
            $user = User::create([
                'id_role' => $role->id_role,
                'nama' => trim($data['nama']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'no_telepon' => trim($data['no_telepon']),
            ]);

            match ($role->nama_role) {
                Role::PELANGGAN => Customer::create([
                    'user_id' => $user->id_user,
                    'alamat' => trim((string) $data['alamat']),
                    'tanggal_lahir' => $data['tanggal_lahir'],
                ]),
                Role::DOKTER => Doctor::create([
                    'user_id' => $user->id_user,
                    'spesialisasi' => trim((string) $data['spesialisasi']),
                ]),
                Role::TERAPIS => Therapist::create([
                    'user_id' => $user->id_user,
                    'keahlian' => trim((string) $data['keahlian']),
                ]),
                default => null,
            };
        });

        return back()->with('success', "Pengguna {$data['nama']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user()->loadMissing('role');
        $isPetugasOnly = $actor->hasRole(Role::PETUGAS_KLINIK) && ! $actor->hasRole(Role::ADMIN);

        $user->loadMissing(['role', 'customer', 'doctor', 'therapist']);

        if ($isPetugasOnly && $user->role?->nama_role !== Role::PELANGGAN) {
            abort(403, 'Petugas Klinik hanya dapat mengubah data Pelanggan.');
        }

        $data = $request->validate([
            'id_role' => ['required', 'integer', 'exists:roles,id_role'],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id_user, 'id_user')],
            'no_telepon' => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'keahlian' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
        ]);

        $newRole = Role::findOrFail($data['id_role']);
        if ($isPetugasOnly && $newRole->nama_role !== Role::PELANGGAN) {
            abort(403, 'Petugas Klinik tidak dapat mengubah peran pengguna.');
        }

        // Hormati trigger PostgreSQL trg_users_validate_role_change:
        // Jika user sudah memiliki profil spesifik (customer/doctor/therapist), peran tidak dapat diubah.
        if (
            $user->id_role !== $newRole->id_role
            && ($user->customer !== null || $user->doctor !== null || $user->therapist !== null)
        ) {
            return back()->withErrors([
                'id_role' => 'Peran tidak dapat diubah karena akun sudah memiliki profil '.($user->role?->nama_role ?? '').' yang terikat riwayat klinik.',
            ]);
        }

        DB::transaction(function () use ($user, $data, $newRole): void {
            $update = [
                'id_role' => $newRole->id_role,
                'nama' => trim($data['nama']),
                'email' => mb_strtolower(trim($data['email'])),
                'no_telepon' => trim($data['no_telepon']),
            ];

            if (! empty($data['password'])) {
                $update['password'] = Hash::make($data['password']);
            }

            $user->update($update);

            if ($newRole->nama_role === Role::DOKTER && ! blank($data['spesialisasi'] ?? null)) {
                Doctor::updateOrCreate(
                    ['user_id' => $user->id_user],
                    ['spesialisasi' => trim((string) $data['spesialisasi'])],
                );
            } elseif ($newRole->nama_role === Role::TERAPIS && ! blank($data['keahlian'] ?? null)) {
                Therapist::updateOrCreate(
                    ['user_id' => $user->id_user],
                    ['keahlian' => trim((string) $data['keahlian'])],
                );
            } elseif ($newRole->nama_role === Role::PELANGGAN && ! blank($data['alamat'] ?? null) && ! blank($data['tanggal_lahir'] ?? null)) {
                Customer::updateOrCreate(
                    ['user_id' => $user->id_user],
                    [
                        'alamat' => trim((string) $data['alamat']),
                        'tanggal_lahir' => $data['tanggal_lahir'],
                    ],
                );
            }
        });

        return back()->with('success', "Data pengguna {$data['nama']} berhasil diperbarui.");
    }
}
