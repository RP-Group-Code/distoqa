<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $table = 'satuan';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'satuan_id');
    }
}
