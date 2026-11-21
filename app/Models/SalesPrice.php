<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesPrice extends Model
{
    use BelongsToBranch;

    protected $table = 'harga_jual';

    protected $fillable = [
        'barang_id',
        'gorup_customer_id',
        'harga',
        'berlaku_mulai',
        'berlaku_sampai',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'barang_id');
    }

    public function groupCustomer(): BelongsTo
    {
        return $this->belongsTo(GroupCustomer::class, 'gorup_customer_id');
    }
}
