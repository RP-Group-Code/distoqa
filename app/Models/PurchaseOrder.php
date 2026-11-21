<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PurchaseOrder extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'purchase_order_head';

    protected $fillable = [
        'supplier_id',
        'cabang_id',
        'doc_no',
        'status',
        'created_by',
        'approved_by',
        'due_date',
        'total_dpp',
        'total_ppn',
        'grand_total',
        'currency',
        'payment_term',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $purchaseOrder): void {
            if (Auth::check() && !$purchaseOrder->created_by) {
                $purchaseOrder->created_by = Auth::id();
            }
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_head_id');
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class, 'purchase_order_head_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
