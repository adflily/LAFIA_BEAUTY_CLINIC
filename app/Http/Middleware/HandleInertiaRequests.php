<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user()?->loadMissing(['role', 'customer', 'doctor', 'therapist']);
        $authUser = null;

        if ($user) {
            $nama = (string) $user->nama;
            $parts = preg_split('/\s+/', trim($nama)) ?: [];
            $initials = '';
            foreach (array_slice($parts, 0, 2) as $part) {
                $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            }

            $roleName = $user->role?->nama_role;
            $authUser = [
                'id_user' => $user->id_user,
                'nama' => $user->nama,
                'email' => $user->email,
                'no_telepon' => $user->no_telepon,
                'role' => $roleName,
                'initials' => $initials ?: 'LF',
                'subtitle' => match ($roleName) {
                    Role::DOKTER => $user->doctor?->spesialisasi,
                    Role::TERAPIS => $user->therapist?->keahlian,
                    default => null,
                },
                'customer' => $roleName === Role::PELANGGAN && $user->customer ? [
                    'id_customer' => $user->customer->id_customer,
                    'alamat' => $user->customer->alamat,
                    'tanggal_lahir' => optional($user->customer->tanggal_lahir)->format('Y-m-d'),
                ] : null,
            ];
        }

        $cart = $request->session()->get('cart', []);
        $cartCount = array_sum(array_map(static fn ($qty): int => (int) $qty, is_array($cart) ? $cart : []));

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $authUser,
            ],
            'cartCount' => $cartCount,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}
