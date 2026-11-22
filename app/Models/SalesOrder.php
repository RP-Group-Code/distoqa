<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class SalesOrder extends Model
{
    use BelongsToBranch;

    use SoftDeletes;

    protected $table = 'sales_order_head';

    protected $fillable = [
        'customer_id',
        'salesman_id',
        'cabang_id',
        'doc_no',
        'status',
        'created_by',
        'approved_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $salesOrder): void {
            if (Auth::check() && !$salesOrder->created_by) {
                $salesOrder->created_by = Auth::id();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class)->withTrashed();
    }

    public function details(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_head_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
