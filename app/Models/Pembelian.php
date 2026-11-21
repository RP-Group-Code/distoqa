<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pembelian extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'pembelian_head';

    protected $fillable = [
        'supplier_id',
        'cabang_id',
        'purchase_order_head_id',
        'purchase_invoice_head_id',
        'doc_no',
        'status',
        'overdue_date',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_head_id');
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_head_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PembelianDetail::class, 'pembelian_head_id');
    }
}
