<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GroupCustomer extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'group_customer';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function salesPrices(): HasMany
    {
        return $this->hasMany(SalesPrice::class, 'gorup_customer_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'group_customer_id');
    }
}
