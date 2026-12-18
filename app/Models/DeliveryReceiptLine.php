<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryReceiptLine extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2'];
    }
}
