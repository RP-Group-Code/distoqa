<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'customer';

    protected $fillable = [
        'group_customer_id',
        'salesman_id',
        'kode',
        'nama',
        'owner_name',
        'alamat',
        'nik',
        'npwp',
        'kontak',
        'email',
        'foto_ktp',
        'foto_tempat',
        'status',
    ];

    public function groupCustomer(): BelongsTo
    {
        return $this->belongsTo(GroupCustomer::class, 'group_customer_id');
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class, 'salesman_id');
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
