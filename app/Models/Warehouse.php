<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $table = 'gudang';

    protected $fillable = [
        'kode',
        'nama',
        'cabang_id',
        'status',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'gudang_id');
    }
}
