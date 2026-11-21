<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemGroup extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'group_barang';

    protected $fillable = [
        'jenis_barang_id',
        'kode',
        'nama',
    ];

    public function itemType(): BelongsTo
    {
        return $this->belongsTo(ItemType::class, 'jenis_barang_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'group_barang_id');
    }
}
