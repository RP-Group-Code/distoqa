<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final class TransactionEditLock
{
    public static function isLocked(?string $status): bool
    {
        return in_array(strtolower(trim($status ?? '')), ['approved', 'post'], true);
    }

    public static function ensureEditable(?string $status): void
    {
        abort_if(self::isLocked($status), 403, 'Transaksi berstatus Approved atau Post tidak dapat diedit.');
    }

    public static function ensureDeletable(?string $status): void
    {
        abort_if(self::isLocked($status), 403, 'Transaksi berstatus Approved atau Post tidak dapat dihapus.');
    }

    public static function ensureBulkEditable(Builder $query, array $ids, string $column = 'status'): void
    {
        $statuses = $query->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck($column, 'id');

        foreach ($ids as $index => $id) {
            if (! $statuses->has($id)) {
                throw ValidationException::withMessages(["ids.$index" => 'Transaksi yang dipilih tidak tersedia.']);
            }

            self::ensureEditable($statuses[$id]);
        }
    }
}
