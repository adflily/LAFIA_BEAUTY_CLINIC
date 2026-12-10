<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecord extends Model
{
    protected $table = 'medical_records';

    protected $primaryKey = 'id_record';

    public $timestamps = false;

    protected $fillable = [
        'id_reservation',
        'tanggal_pemeriksaan',
        'keluhan',
        'diagnosis',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pemeriksaan' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation', 'id_reservation');
    }
}
