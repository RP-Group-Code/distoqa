<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'mobil';

    protected $fillable = [
        'jenis_mobil_id',
        'plat_nomor',
        'nama',
        'status',
        'driver_user_id',
    ];

    public function carType(): BelongsTo
    {
        return $this->belongsTo(CarType::class, 'jenis_mobil_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }
}
