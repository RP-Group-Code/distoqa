<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarehouseLoad extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'load_barang_head';

    protected $fillable = [
        'delivery_head_id',
        'sales_order_head_id',
        'gudang_id',
        'mobil_id',
        'driver_user_id',
        'tanggal_keberangkatan',
        'doc_no',
        'status',
        'created_by',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_head_id');
    }

    public function deliveries(): BelongsToMany
    {
        return $this->belongsToMany(Delivery::class, 'load_barang_do', 'load_barang_head_id', 'delivery_head_id');
    }

    public function sourceDeliveries(): Collection
    {
        return $this->deliveries->isNotEmpty() ? $this->deliveries : collect([$this->delivery])->filter();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'gudang_id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'mobil_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(WarehouseLoadDetail::class, 'load_barang_head_id');
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'load_barang_head_id');
    }
}
