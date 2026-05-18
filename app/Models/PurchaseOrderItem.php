<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $table = 'purchase_order_detail';

    protected $fillable = [
        'purchase_order_head_id',
        'barang_id',
        'qty',
        'dpp',
        'ppn',
        'disc',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'dpp' => 'decimal:2',
            'ppn' => 'decimal:2',
            'disc' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $detail): void {
            $dpp = (float) ($detail->dpp ?? 0);
            $ppnPercentage = (float) ($detail->ppn ?? 11);
            $discPercentage = (float) ($detail->disc ?? 0);
            $dppAfterDiscount = max(0, $dpp - ($dpp * $discPercentage / 100));
            $ppnValue = $dppAfterDiscount * ($ppnPercentage / 100);

            $detail->total = $dppAfterDiscount + $ppnValue;
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_head_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }
}
