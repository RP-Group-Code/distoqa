<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class EmployeeTransfer extends Model
{
    protected $table = 'mutasi_pegawai';

    protected $fillable = [
        'pegawai_id', 'nama_pegawai', 'jenis', 'arah', 'cabang_asal_id', 'cabang_tujuan_id',
        'cabang_asal_nama', 'cabang_tujuan_nama', 'jabatan_asal_id', 'jabatan_tujuan_id',
        'jabatan_asal_nama', 'jabatan_tujuan_nama', 'kategori_asal', 'kategori_tujuan',
        'grade_asal', 'grade_tujuan', 'nip_lama', 'nip_baru', 'alasan', 'diproses_oleh', 'nama_pemroses',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pegawai_id');
    }

    public static function sourceState(Employee $employee): string
    {
        return hash('sha256', json_encode([
            $employee->id, $employee->nip, $employee->jabatan_id, $employee->jobPosition?->kategori,
            (string) $employee->grade, $employee->cabang_id, $employee->status,
        ]));
    }

    /** @return array<int, array<JobPosition>> */
    public static function destinationOptions(Employee $employee, Collection $positions, string $type, ?string $direction): array
    {
        $categories = array_keys(JobPosition::EMPLOYMENT_CATEGORIES);
        $sourceCategory = $employee->jobPosition?->kategori;
        $sourceRank = array_search($sourceCategory, $categories, true);
        if ($sourceRank === false || ($type === 'vertikal' && ! in_array($direction, ['naik', 'turun'], true))) {
            return [];
        }

        $options = [];
        foreach ($positions as $position) {
            $rule = $position->employmentRule();
            if ($position->status !== 'active' || ! $rule) {
                continue;
            }
            $rank = array_search($position->kategori, $categories, true);
            if (($type === 'rotasi' && $position->kategori !== $sourceCategory)
                || ($type === 'vertikal' && $direction === 'naik' && $rank > $sourceRank)
                || ($type === 'vertikal' && $direction === 'turun' && $rank < $sourceRank)) {
                continue;
            }
            foreach ($rule['grades'] as $grade) {
                $grade = (int) $grade;
                if (($type === 'rotasi' && $grade !== (int) $employee->grade)
                    || ($type === 'vertikal' && $direction === 'naik' && $grade <= (int) $employee->grade)
                    || ($type === 'vertikal' && $direction === 'turun' && $grade >= (int) $employee->grade)) {
                    continue;
                }
                $options[$grade][] = $position;
            }
        }
        ksort($options, SORT_NUMERIC);

        return $options;
    }

    public static function nextNip(JobPosition $position): string
    {
        $rule = $position->employmentRule();
        $used = array_fill_keys(Employee::withoutGlobalScope('workspace_branch')->pluck('nip')->all(), true);
        foreach (self::get(['nip_lama', 'nip_baru']) as $transfer) {
            $used[$transfer->nip_lama] = true;
            $used[$transfer->nip_baru] = true;
        }
        for ($sequence = 1; $sequence < 10 ** $rule['nip_digits']; $sequence++) {
            $nip = $rule['nip_prefix'].str_pad((string) $sequence, $rule['nip_digits'], '0', STR_PAD_LEFT);
            if (! isset($used[$nip])) {
                return $nip;
            }
        }

        throw ValidationException::withMessages(['jabatan_tujuan_id' => 'Nomor pegawai kategori tujuan sudah habis.']);
    }
}
