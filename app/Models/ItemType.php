<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemType extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'jenis_barang';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function itemGroups(): HasMany
    {
        return $this->hasMany(ItemGroup::class, 'jenis_barang_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'jenis_barang_id');
    }
}
