<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchasePrice extends Model
{
    use BelongsToBranch;

    protected $table = 'harga_beli';

    protected $fillable = [
        'barang_id',
        'kode_harga',
        'nominal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }
}
