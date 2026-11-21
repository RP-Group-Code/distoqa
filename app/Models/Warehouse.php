<?php

namespace App\Models;

use App\Support\BranchData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $table = 'gudang';

    protected $fillable = [
        'kode',
        'nama',
        'cabang_id',
        'status',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('workspace_branch', function (Builder $query): void {
            BranchData::scope($query, 'gudang');
        });
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'gudang_cabang', 'gudang_id', 'cabang_id')->withTrashed();
    }

    public function primaryBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'cabang_id')->withTrashed();
    }

    public function assignedBranches(): Collection
    {
        $this->loadMissing(['branches', 'primaryBranch']);

        return $this->primaryBranch ? $this->branches->merge([$this->primaryBranch]) : $this->branches;
    }

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->where(fn ($query) => $query->where('gudang.cabang_id', $branchId)
            ->orWhereHas('branches', fn ($branches) => $branches->whereKey($branchId)));
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'gudang_id');
    }
}
