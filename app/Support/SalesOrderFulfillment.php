<?php

namespace App\Support;

use App\Models\SalesOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class SalesOrderFulfillment
{
    public static function available(): bool
    {
        return Schema::hasTable('delivery_receipts') && Schema::hasTable('delivery_receipt_lines');
    }

    public static function received(array $orderIds): Collection
    {
        if (! self::available() || $orderIds === []) {
            return collect();
        }

        return BranchData::table('delivery_receipts')
            ->join('delivery_receipt_lines as lines', 'lines.delivery_receipt_id', '=', 'delivery_receipts.id')
            ->whereIn('delivery_receipts.sales_order_head_id', $orderIds)
            ->selectRaw('lines.sales_order_detail_id, SUM(lines.qty) as received_qty')
            ->groupBy('lines.sales_order_detail_id')->pluck('received_qty', 'sales_order_detail_id');
    }

    public static function progress(SalesOrder $order, Collection $received): array
    {
        $rows = $order->details->map(function ($line) use ($received) {
            $ordered = (int) round((float) $line->qty * 100);
            $accepted = (int) round((float) $received->get($line->id, 0) * 100);

            return ['line' => $line, 'ordered' => $ordered / 100, 'received' => $accepted / 100,
                'remaining' => max(0, $ordered - $accepted) / 100];
        });
        $positive = $rows->filter(fn ($row) => $row['ordered'] > 0);
        $complete = $positive->isNotEmpty() && $positive->every(fn ($row) => $row['remaining'] <= 0);
        $status = $order->status === 'cancelled' ? 'Dibatalkan'
            : ($complete ? 'Terpenuhi' : ($rows->sum('received') > 0 ? 'Sebagian Dipenuhi' : 'Belum Dipenuhi'));

        return ['status' => $status, 'rows' => $rows, 'complete' => $complete];
    }

    public static function stockProgress(Collection $orders): Collection
    {
        if ($orders->isEmpty()) {
            return collect();
        }

        $posted = BranchData::table('load_barang_head')
            ->join('load_barang_detail as detail', 'detail.load_barang_head_id', '=', 'load_barang_head.id')
            ->join('delivery_head as source_do', 'source_do.id', '=', DB::raw('COALESCE(detail.delivery_head_id, load_barang_head.delivery_head_id)'))
            ->where('load_barang_head.status', 'post')->whereNull('load_barang_head.deleted_at')
            ->whereNull('source_do.deleted_at')->where('source_do.cabang_id', BranchData::id())
            ->whereIn('source_do.sales_order_head_id', $orders->pluck('id'))
            ->selectRaw('source_do.sales_order_head_id, detail.barang_id, SUM(detail.qty) as qty')
            ->groupBy('source_do.sales_order_head_id', 'detail.barang_id')->get()->groupBy('sales_order_head_id');

        return $orders->mapWithKeys(function ($order) use ($posted) {
            $capacity = $posted->get($order->id, collect())->pluck('qty', 'barang_id')
                ->map(fn ($qty) => max(0, (int) round((float) $qty * 100)))->all();
            $ordered = $fulfilled = 0;
            $complete = true;
            foreach ($order->details->sortBy('id') as $line) {
                $qty = max(0, (int) round((float) $line->qty * 100));
                $used = min($qty, $capacity[$line->barang_id] ?? 0);
                $capacity[$line->barang_id] = ($capacity[$line->barang_id] ?? 0) - $used;
                $ordered += $qty;
                $fulfilled += $used;
                $complete = $complete && $used === $qty;
            }
            $complete = $ordered > 0 && $complete;
            $percentage = $ordered > 0 ? round($fulfilled / $ordered * 100, 2) : 0;
            if (! $complete) {
                $percentage = min(99.99, $percentage);
            }
            $cancelled = $order->status === 'cancelled';
            $status = $cancelled ? 'Dibatalkan' : ($complete ? 'Terpenuhi' : ($fulfilled > 0 ? 'Sebagian Dipenuhi' : 'Belum Dipenuhi'));

            return [$order->id => ['status' => $status, 'percentage' => $percentage,
                'complete' => ! $cancelled && $complete, 'ordered' => $ordered / 100, 'fulfilled' => $fulfilled / 100]];
        });
    }

    public static function ensureLoadUnreceived(int $loadId): void
    {
        if (self::available() && BranchData::table('delivery_receipts')->where('load_barang_head_id', $loadId)->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Muatan sudah memiliki konfirmasi penerimaan customer dan tidak dapat diubah, dibatalkan, atau dihapus.',
            ]);
        }
    }
}
