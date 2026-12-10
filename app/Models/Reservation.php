<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const STATUS_TERKONFIRMASI = 'terkonfirmasi';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'reservations';

    protected $primaryKey = 'id_reservation';

    public $timestamps = false;

    protected $fillable = [
        'id_customer',
        'id_treatment',
        'id_schedule',
        'tanggal_reservasi',
        'status',
        'total_biaya',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_reservasi' => 'datetime',
            'total_biaya' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class, 'id_treatment', 'id_treatment');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'id_schedule', 'id_schedule');
    }

    public function queue(): HasOne
    {
        return $this->hasOne(Queue::class, 'id_reservation', 'id_reservation');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class, 'id_reservation', 'id_reservation');
    }

    public function treatmentRecord(): HasOne
    {
        return $this->hasOne(TreatmentRecord::class, 'id_reservation', 'id_reservation');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'id_reservation', 'id_reservation');
    }
}
