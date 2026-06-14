<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceItem extends Model
{
    protected $table = 'sales_invoice_detail';

    protected $fillable = [
        'sales_invoice_head_id',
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

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class, 'sales_invoice_head_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }
}
