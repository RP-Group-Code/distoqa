<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Item extends Model
{
    use BelongsToBranch;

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
        'track_expiry',
        'shelf_life_days',
        'nama',
        'status',
        'kdUser',
    ];

    protected function casts(): array
    {
        return [
            'track_expiry' => 'boolean',
            'shelf_life_days' => 'integer',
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
            if (blank($item->barcode)) {
                do {
                    $item->barcode = 'BRG'.random_int(100000000000, 999999999999);
                } while (self::query()->where('barcode', $item->barcode)->exists());
            }

            if (! $item->kdUser && Auth::check()) {
                $item->kdUser = Auth::id();
            }
        });

        static::created(function (self $item): void {
            $warehouseIds = Warehouse::query()->pluck('id');

            foreach ($warehouseIds as $warehouseId) {
                Stock::query()->firstOrCreate(
                    [
                        'barang_id' => $item->id,
                        'gudang_id' => $warehouseId,
                    ],
                    [
                        'qty_available' => 0,
                        'qty_reserved' => 0,
                        'qty_damaged' => 0,
                    ]
                );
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
