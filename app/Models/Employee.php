<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $table = 'pegawai';

    protected $fillable = [
        'nip', 'nama', 'user_id', 'jabatan_id', 'tempat_lahir', 'tanggal_lahir',
        'jenis_kelamin', 'alamat', 'kontak', 'email', 'tanggal_masuk',
        'salary', 'tunjangan', 'grade', 'branch', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'salary' => 'decimal:2',
            'tunjangan' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class, 'jabatan_id');
    }
}
