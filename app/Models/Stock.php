<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use BelongsToBranch;

    protected $table = 'stok_barang';

    protected $fillable = [
        'barang_id',
        'gudang_id',
        'qty_available',
        'qty_reserved',
        'qty_damaged',
    ];

    protected function casts(): array
    {
        return [
            'qty_available' => 'decimal:2',
            'qty_reserved' => 'decimal:2',
            'qty_damaged' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'gudang_id');
    }
}
