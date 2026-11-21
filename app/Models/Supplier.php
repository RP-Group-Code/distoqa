<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'supplier';

    protected $fillable = [
        'kode',
        'nama',
        'status',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'supplier_id');
    }
}
