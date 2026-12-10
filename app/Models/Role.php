<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN = 'Admin';
    public const PETUGAS_KLINIK = 'Petugas Klinik';
    public const PELANGGAN = 'Pelanggan';
    public const DOKTER = 'Dokter';
    public const TERAPIS = 'Terapis';

    protected $table = 'roles';

    protected $primaryKey = 'id_role';

    public $timestamps = false;

    protected $fillable = [
        'nama_role',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_role', 'id_role');
    }
}
