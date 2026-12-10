<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    public const STATUS_MENUNGGU_PENGIRIMAN = 'menunggu_pengiriman';
    public const STATUS_DALAM_PENGIRIMAN = 'dalam_pengiriman';
    public const STATUS_TERKIRIM = 'terkirim';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'shipments';

    protected $primaryKey = 'id_shipment';

    public $timestamps = false;

    protected $fillable = [
        'id_order',
        'alamat_pengiriman',
        'status_pengiriman',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'id_order', 'id_order');
    }
}
