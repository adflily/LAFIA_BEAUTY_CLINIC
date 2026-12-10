<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Treatment extends Model
{
    protected $table = 'treatments';

    protected $primaryKey = 'id_treatment';

    public $timestamps = false;

    protected $fillable = [
        'nama_treatment',
        'deskripsi',
        'harga',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'float',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_treatment', 'id_treatment');
    }
}
