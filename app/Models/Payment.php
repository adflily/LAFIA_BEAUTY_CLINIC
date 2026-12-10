<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_REFUND = 'refund';

    public const METODE_QRIS = 'QRIS';
    public const METODE_TRANSFER = 'Transfer bank';
    public const METODE_KARTU_DEBIT = 'Kartu debit';
    public const METODE_TUNAI = 'Tunai';

    protected $table = 'payments';

    protected $primaryKey = 'id_payment';

    public $timestamps = false;

    protected $fillable = [
        'id_reservation',
        'id_order',
        'jumlah_bayar',
        'metode_pembayaran',
        'status_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'float',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation', 'id_reservation');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'id_order', 'id_order');
    }
}
