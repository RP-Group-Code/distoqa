<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosition extends Model
{
    use BelongsToBranch;

    public const EMPLOYMENT_CATEGORIES = [
        'direksi' => ['label' => 'Direksi', 'nip_prefix' => '001', 'nip_digits' => 2, 'grade_min' => 20, 'grade_max' => 25],
        'branch_head' => ['label' => 'Branch Head / Subbranch Head', 'nip_prefix' => '001', 'nip_digits' => 3, 'grade_min' => 16, 'grade_max' => 19],
        'manager' => ['label' => 'Manager', 'nip_prefix' => '002', 'nip_digits' => 3, 'grade_min' => 13, 'grade_max' => 16],
        'supervisor' => ['label' => 'Supervisor', 'nip_prefix' => '003', 'nip_digits' => 3, 'grade_min' => 8, 'grade_max' => 13],
        'staff_engineer' => ['label' => 'Staff / Engineer', 'nip_prefix' => '008', 'nip_digits' => 3, 'grade_min' => 5, 'grade_max' => 12],
        'lapangan' => ['label' => 'Lapangan', 'nip_prefix' => '991', 'nip_digits' => 3, 'grade_min' => 1, 'grade_max' => 4],
    ];

    protected $table = 'jabatan';

    protected $fillable = ['kode', 'nama', 'kategori', 'deskripsi', 'tanggung_jawab', 'status'];

    public function employmentRule(): ?array
    {
        $rule = self::EMPLOYMENT_CATEGORIES[$this->kategori] ?? null;

        if ($rule === null) {
            return null;
        }

        return $rule + [
            'grades' => array_map('strval', range($rule['grade_min'], $rule['grade_max'])),
            'nip_pattern' => $rule['nip_prefix'].'[0-9]{'.$rule['nip_digits'].'}',
            'nip_example' => $rule['nip_prefix'].str_pad('1', $rule['nip_digits'], '0', STR_PAD_LEFT),
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'jabatan_id');
    }
}
