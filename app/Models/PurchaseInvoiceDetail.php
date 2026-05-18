<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoiceDetail extends Model
{
    protected $table = 'pembelian_invoice_detail';

    protected $fillable = [
        'pembelian_invoice_head_id',
        'barang_id',
        'hargabeli_id',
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

        static::saved(function (self $detail): void {
            self::syncInvoiceSubtotal($detail->pembelian_invoice_head_id);
        });

        static::deleted(function (self $detail): void {
            self::syncInvoiceSubtotal($detail->pembelian_invoice_head_id);
        });
    }

    public function invoiceHead(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'pembelian_invoice_head_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }

    public function hargaBeli(): BelongsTo
    {
        return $this->belongsTo(PurchasePrice::class, 'hargabeli_id');
    }

    private static function syncInvoiceSubtotal(?int $invoiceHeadId): void
    {
        if (!$invoiceHeadId) {
            return;
        }

        $invoice = PurchaseInvoice::query()->find($invoiceHeadId);

        if (!$invoice) {
            return;
        }

        $subtotal = self::query()
            ->where('pembelian_invoice_head_id', $invoiceHeadId)
            ->sum('total');

        $invoice->subtotal = $subtotal;
        $invoice->save();
    }
}
