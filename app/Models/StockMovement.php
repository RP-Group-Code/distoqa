<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use BelongsToBranch;

    protected $table = 'stok_kartu';

    protected $fillable = [
        'barang_id',
        'gudang_id',
        'trx_at',
        'trx_type',
        'trx_id',
        'doc_no',
        'qty_in',
        'qty_out',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'trx_at' => 'datetime',
            'qty_in' => 'decimal:2',
            'qty_out' => 'decimal:2',
            'balance' => 'decimal:2',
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
