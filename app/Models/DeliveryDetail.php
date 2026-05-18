<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryDetail extends Model
{
    protected $table = 'delivery_detail';

    protected $fillable = [
        'delivery_head_id',
        'barang_id',
        'qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_head_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }
}

