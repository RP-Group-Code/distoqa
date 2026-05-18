<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Item extends Model
{
    protected $table = 'barang';

    protected $fillable = [
        'Kdbrg',
        'jenis_barang_id',
        'group_barang_id',
        'satuan_id',
        'supplier_id',
        'gudang_id',
        'satuan2',
        'satuan3',
        'satuan4',
        'isi1',
        'isi2',
        'isi3',
        'isi4',
        'harga_beli',
        'ppn',
        'sku',
        'barcode',
        'nama',
        'kdUser',
    ];

    protected function casts(): array
    {
        return [
            'isi1' => 'decimal:2',
            'isi2' => 'decimal:2',
            'isi3' => 'decimal:2',
            'isi4' => 'decimal:2',
            'harga_beli' => 'decimal:2',
            'ppn' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            if (! $item->kdUser && Auth::check()) {
                $item->kdUser = Auth::id();
            }
        });
    }

    public function inputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kdUser');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'gudang_id');
    }

    public function satuan1(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'satuan_id');
    }

    public function satuanDua(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'satuan2');
    }

    public function satuanTiga(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'satuan3');
    }

    public function satuanEmpat(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'satuan4');
    }

    public function purchasePrices(): HasMany
    {
        return $this->hasMany(PurchasePrice::class, 'barang_id');
    }

    public function salesPrices(): HasMany
    {
        return $this->hasMany(SalesPrice::class, 'barang_id');
    }
}
