<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $table = 'inventories';

    protected $primaryKey = 'id_inventory';

    public $timestamps = false;

    protected $fillable = [
        'id_product',
        'jumlah_stok',
        'stok_minimum',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'integer',
            'stok_minimum' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'id_product', 'id_product');
    }

    public function stockStatus(): string
    {
        if ($this->jumlah_stok <= 0) {
            return 'stok habis';
        }

        if ($this->jumlah_stok <= $this->stok_minimum) {
            return 'stok menipis';
        }

        return 'aman';
    }
}
