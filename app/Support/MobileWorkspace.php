<?php

namespace App\Support;

use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class MobileWorkspace
{
    public static function salesOrders(User $user): Builder
    {
        return self::restrictSalesOrders(SalesOrder::query(), $user);
    }

    public static function restrictSalesOrders(Builder $query, User $user): Builder
    {
        $salesmanId = $user->salesman?->id;

        return $query->where(function (Builder $orders) use ($user, $salesmanId) {
            $orders->where(function (Builder $unassigned) use ($user) {
                $unassigned->whereNull('salesman_id')->where('created_by', $user->id);
            });

            if ($salesmanId !== null) {
                $orders->orWhere('salesman_id', $salesmanId);
            }
        });
    }
}
