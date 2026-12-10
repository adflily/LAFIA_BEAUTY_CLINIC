<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $rememberTokenName = '';

    protected $fillable = [
        'id_role',
        'nama',
        'email',
        'password',
        'no_telepon',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'user_id', 'id_user');
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class, 'user_id', 'id_user');
    }

    public function therapist(): HasOne
    {
        return $this->hasOne(Therapist::class, 'user_id', 'id_user');
    }

    public function hasRole(string ...$roles): bool
    {
        $roleName = $this->role?->nama_role;

        return $roleName !== null && in_array($roleName, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::ADMIN, Role::PETUGAS_KLINIK);
    }

    public function homePath(): string
    {
        return match ($this->role?->nama_role) {
            Role::ADMIN, Role::PETUGAS_KLINIK => '/admin/dashboard',
            Role::DOKTER => '/dokter/jadwal',
            Role::TERAPIS => '/terapis/jadwal',
            default => '/treatments',
        };
    }
}
