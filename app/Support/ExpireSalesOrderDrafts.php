<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

final class ExpireSalesOrderDrafts
{
    public const HOURS = 12;

    public function currentBranch(): array
    {
        $branchId = BranchData::id();

        return $branchId ? $this->forBranch($branchId) : ['expired' => 0, 'failed' => 0];
    }

    public function allBranches(bool $dryRun = false): array
    {
        $branches = DB::table('sales_order_head')->whereNull('deleted_at')->where('status', 'draft')
            ->where('created_at', '<=', now()->subHours(self::HOURS))->whereNotNull('cabang_id')
            ->distinct()->pluck('cabang_id');
        $totals = ['expired' => 0, 'failed' => 0];
        foreach ($branches as $branchId) {
            $result = $this->forBranch((int) $branchId, $dryRun);
            $totals['expired'] += $result['expired'];
            $totals['failed'] += $result['failed'];
        }

        return $totals;
    }

    private function forBranch(int $branchId, bool $dryRun = false): array
    {
        $attributes = request()->attributes;
        $hadBranch = $attributes->has(BranchData::REQUEST_ATTRIBUTE);
        $previousBranch = $attributes->get(BranchData::REQUEST_ATTRIBUTE);
        $attributes->set(BranchData::REQUEST_ATTRIBUTE, $branchId);
        $cutoff = now()->subHours(self::HOURS);
        $counts = ['expired' => 0, 'failed' => 0];

        try {
            $eligible = fn () => SalesOrder::query()->where('status', 'draft')->where('created_at', '<=', $cutoff)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('delivery_head')
                    ->whereColumn('delivery_head.sales_order_head_id', 'sales_order_head.id'));
            if ($dryRun) {
                return ['expired' => $eligible()->count(), 'failed' => 0];
            }

            $auditAvailable = Schema::hasTable('user_activity_logs');
            $eligible()->select('sales_order_head.id')->chunkById(100, function ($orders) use ($eligible, $branchId, $auditAvailable, &$counts) {
                foreach ($orders as $candidate) {
                    try {
                        $expired = DB::transaction(function () use ($eligible, $candidate, $branchId, $auditAvailable): bool {
                            // Approval and cleanup serialize on the same SO row. Recheck status,
                            // age, and linked DOs after acquiring the lock, never from a stale list.
                            $order = SalesOrder::query()->lockForUpdate()->find($candidate->id);
                            if (! $order || ! $eligible()->whereKey($order->id)->exists()) {
                                return false;
                            }
                            StockMutationSync::clearTransaction('sales_order', (int) $order->id);
                            $at = now();
                            // Avoid attributing an automatic deletion to the user whose request
                            // happens to trigger cleanup. Details and document numbers are retained.
                            DB::table('sales_order_head')->where('id', $order->id)->where('cabang_id', $branchId)
                                ->update(['deleted_at' => $at, 'updated_at' => $at]);
                            if ($auditAvailable) {
                                $owner = DB::table('users')->where('id', $order->created_by)->where('cabang_id', $branchId)->first(['id', 'username', 'name']);
                                AuditLog::create([
                                    'user_id' => $owner?->id, 'cabang_id' => $branchId,
                                    'username' => $owner?->username, 'nama' => $owner?->name ?? 'Sistem',
                                    'kind' => 'system', 'action' => 'Expired SO otomatis (Sistem, 12 jam)',
                                    'document_type' => 'sales_order_head', 'document_id' => $order->id,
                                    'document_no' => $order->doc_no, 'status' => 'expired', 'occurred_at' => $at,
                                ]);
                            }

                            return true;
                        }, 3);
                        if ($expired) {
                            $counts['expired']++;
                            Log::info('SO draft expired automatically after 12 hours', ['sales_order_id' => $candidate->id, 'cabang_id' => $branchId]);
                        }
                    } catch (\Throwable $exception) {
                        $counts['failed']++;
                        report($exception);
                    }
                }
            });

            return $counts;
        } finally {
            if ($hadBranch) {
                $attributes->set(BranchData::REQUEST_ATTRIBUTE, $previousBranch);
            } else {
                $attributes->remove(BranchData::REQUEST_ATTRIBUTE);
            }
        }
    }
}
