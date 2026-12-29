<?php

namespace App\Models\Concerns;

use App\Support\BranchData;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('workspace_branch', function (Builder $query): void {
            BranchData::scope($query, $query->getModel()->getTable());
        });

        static::saving(function ($record): void {
            $branchId = BranchData::id();
            if ($branchId === null) {
                return;
            }

            if ($record->exists) {
                abort_unless((int) $record->getRawOriginal('cabang_id') === $branchId, 403);
                if ($record->getTable() === 'pegawai' && request()->attributes->get('employee_transfer_record') === $record) {
                    return;
                }
                $record->cabang_id = $branchId;
                if (isset(BranchData::DOCUMENTS[$record->getTable()])) {
                    $record->created_by = $record->getRawOriginal('created_by');
                }

                return;
            }

            $record->cabang_id = $branchId;
            if (isset(BranchData::DOCUMENTS[$record->getTable()])) {
                $record->created_by = request()->user()->getKey();
            }
        });

        static::created(function ($record): void {
            $table = $record->getTable();
            if (BranchData::id() === null || ! isset(BranchData::DOCUMENTS[$table])) {
                return;
            }

            $record->getConnection()->table('transaksi_cabang')->insert([
                'jenis' => $table,
                'dokumen_id' => $record->getKey(),
                'cabang_id' => $record->cabang_id,
                'created_by' => $record->created_by,
                'created_at' => $record->created_at,
            ]);
        });
    }

    public function save(array $options = [])
    {
        if (! $this->exists && BranchData::id() !== null && isset(BranchData::DOCUMENTS[$this->getTable()])) {
            return $this->getConnection()->transaction(fn () => parent::save($options));
        }

        return parent::save($options);
    }
}
