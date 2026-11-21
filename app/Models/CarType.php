<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CarType extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'jenis_mobil';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class, 'jenis_mobil_id');
    }
}

