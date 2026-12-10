<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Queue extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIPANGGIL = 'dipanggil';
    public const STATUS_DILAYANI = 'dilayani';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_LEWATI = 'lewati';

    protected $table = 'queues';

    protected $primaryKey = 'id_queue';

    public $timestamps = false;

    protected $fillable = [
        'id_reservation',
        'nomor_antrean',
        'status_antrean',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation', 'id_reservation');
    }
}
