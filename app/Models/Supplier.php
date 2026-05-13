<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'supplier';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'supplier_id');
    }
}
