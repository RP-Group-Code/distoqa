<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes;

    protected $table = 'cabang';

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'cabang_id');
    }
}
