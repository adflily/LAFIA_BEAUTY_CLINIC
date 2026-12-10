<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentRecord extends Model
{
    protected $table = 'treatment_records';

    protected $primaryKey = 'id_treatment_record';

    public $timestamps = false;

    protected $fillable = [
        'id_reservation',
        'tanggal_treatment',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_treatment' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation', 'id_reservation');
    }
}
