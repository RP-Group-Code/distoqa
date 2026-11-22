<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseLoadDetail extends Model
{
    protected $table = 'load_barang_detail';

    protected $fillable = [
        'load_barang_head_id',
        'barang_id',
        'delivery_head_id',
        'qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
        ];
    }

    public function warehouseLoad(): BelongsTo
    {
        return $this->belongsTo(WarehouseLoad::class, 'load_barang_head_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }
}
