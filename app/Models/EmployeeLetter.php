<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeLetter extends Model
{
    public const TYPES = [
        'cuti' => 'Pengajuan Izin / Cuti',
        'pengantar' => 'Surat Pengantar',
        'internal' => 'Surat Internal',
        'eksternal' => 'Surat Eksternal',
        'nota_dinas' => 'Nota Dinas',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['signature_png', 'verification_token'];

    protected function casts(): array
    {
        return ['leave_start' => 'date', 'leave_end' => 'date', 'approved_at' => 'datetime'];
    }
}
