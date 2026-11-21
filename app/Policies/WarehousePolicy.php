<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;
use App\Support\BranchData;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPowerAdmin() || $user->hasAppRole(['admin', 'warehouse', 'operations']) || $this->isBranchHead($user);
    }

    public function viewAll(User $user): bool
    {
        if (BranchData::id() !== null) {
            return false;
        }

        return $user->isPowerAdmin() || ($user->hasAppRole('operations') && ! $this->isBranchHead($user));
    }

    public function branchId(User $user): ?int
    {
        $branch = $user->officeBranch;
        if ($user->cabang_id === null && $this->isBranchHead($user)) {
            $branch = $user->employee->officeBranch;
        }

        return $branch && ! $branch->trashed() ? $branch->id : null;
    }

    public function create(User $user): bool
    {
        return $user->isPowerAdmin() || $this->viewAll($user) || ($user->hasAppRole(['admin', 'warehouse', 'operations'])
            && ! $this->isBranchHead($user) && $this->branchId($user) !== null);
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $this->viewAll($user) || ($this->create($user)
            && $warehouse->assignedBranches()->contains('id', $this->branchId($user)));
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $this->update($user, $warehouse) && ($user->isPowerAdmin() || ! $this->viewAll($user)
            || $warehouse->assignedBranches()->count() <= 1);
    }

    public function assignBranches(User $user, ?Warehouse $warehouse = null): bool
    {
        if (BranchData::id() !== null && $warehouse && (int) $warehouse->cabang_id !== BranchData::id()) {
            return false;
        }

        return $user->isPowerAdmin() || ($this->viewAll($user) && ($warehouse?->assignedBranches()->count() ?? 0) <= 1);
    }

    private function isBranchHead(User $user): bool
    {
        $employee = $user->employee;

        return $employee?->status === 'active' && $employee->jobPosition?->kategori === 'branch_head';
    }
}
