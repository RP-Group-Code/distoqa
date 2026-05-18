<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customer';

    protected $fillable = [
        'group_customer_id',
        'kode',
        'nama',
    ];

    public function groupCustomer(): BelongsTo
    {
        return $this->belongsTo(GroupCustomer::class, 'group_customer_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'customer_id');
    }

    public function penjualans(): HasMany
    {
        return $this->hasMany(Penjualan::class, 'customer_id');
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'customer_id');
    }
}
