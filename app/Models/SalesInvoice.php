<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoice extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'sales_invoice_head';

    protected $fillable = [
        'customer_id',
        'load_barang_head_id',
        'penjualan_head_id',
        'doc_no',
        'payment_status',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function warehouseLoad(): BelongsTo
    {
        return $this->belongsTo(WarehouseLoad::class, 'load_barang_head_id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_head_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class, 'sales_invoice_head_id');
    }
}
