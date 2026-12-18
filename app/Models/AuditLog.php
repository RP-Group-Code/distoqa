<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'user_activity_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id', 'cabang_id', 'user_activity_session_id', 'username', 'nama',
        'kind', 'action', 'document_type', 'document_id', 'document_no', 'status', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
