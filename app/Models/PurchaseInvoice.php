<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PurchaseInvoice extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'pembelian_invoice_head';

    protected $fillable = [
        'purchase_order_head_id',
        'doc_no',
        'status',
        'overdue_date',
        'subtotal',
        'user_created',
        'user_lastupdated',
        'user_lastdeleted',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $invoice): void {
            if (Auth::check()) {
                $invoice->user_created = $invoice->user_created ?: Auth::id();
                $invoice->user_lastupdated = Auth::id();
            }
        });

        static::updating(function (self $invoice): void {
            if (Auth::check()) {
                $invoice->user_lastupdated = Auth::id();
            }
        });

        static::deleting(function (self $invoice): void {
            if (Auth::check() && !$invoice->isForceDeleting()) {
                $invoice->user_lastdeleted = Auth::id();
                $invoice->saveQuietly();
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_created');
    }

    public function lastUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_lastupdated');
    }

    public function lastDeletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_lastdeleted');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceDetail::class, 'pembelian_invoice_head_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_head_id');
    }

    public function pembelian(): HasOne
    {
        return $this->hasOne(Pembelian::class, 'purchase_invoice_head_id');
    }
}
