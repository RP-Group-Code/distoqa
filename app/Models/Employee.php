<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use BelongsToBranch;

    protected $table = 'pegawai';

    protected $fillable = [
        'nip', 'nama', 'user_id', 'jabatan_id', 'tempat_lahir', 'tanggal_lahir',
        'jenis_kelamin', 'alamat', 'kontak', 'email', 'tanggal_masuk',
        'salary', 'tunjangan', 'grade', 'branch', 'cabang_id', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'salary' => 'decimal:2',
            'tunjangan' => 'decimal:2',
            'cabang_id' => 'integer',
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

    public function officeBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'cabang_id')->withTrashed();
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(EmployeeTransfer::class, 'pegawai_id');
    }
}
