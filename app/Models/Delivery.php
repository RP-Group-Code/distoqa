<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Delivery extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'delivery_head';

    protected $fillable = [
        'sales_order_head_id',
        'load_barang_head_id',
        'doc_no',
        'status',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_head_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DeliveryDetail::class, 'delivery_head_id');
    }
}
