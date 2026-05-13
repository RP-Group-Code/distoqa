<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $table = 'gudang';

    protected $fillable = [
        'kode',
        'nama',
        'cabang_id',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'gudang_id');
    }
}
