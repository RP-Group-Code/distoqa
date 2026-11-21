<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'satuan';

    protected $fillable = [
        'kode',
        'nama',
        'jenis_penggunaan',
        'keterangan_standar',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'satuan_id');
    }
}
