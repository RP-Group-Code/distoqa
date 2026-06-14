<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesPrice;
use App\Models\SalesOrder;
use App\Support\DocumentNumberGenerator;
use App\Support\StockMutationSync;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function index(): View
    {
        $detailTotals = DB::table('sales_order_detail')
            ->selectRaw("
                sales_order_head_id,
                COUNT(*) as detail_rows,
                COALESCE(SUM(dpp), 0) as total_dpp,
                COALESCE(SUM(dpp * disc / 100), 0) as total_disc,
                COALESCE(SUM((dpp - (dpp * disc / 100)) * ppn / 100), 0) as total_ppn,
                COALESCE(SUM(total), 0) as grand_total
            ")
            ->groupBy('sales_order_head_id');

        $salesOrders = SalesOrder::query()
            ->with(['customer'])
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('detail_totals.sales_order_head_id', '=', 'sales_order_head.id');
            })
            ->select('sales_order_head.*')
            ->selectRaw('COALESCE(detail_totals.detail_rows, 0) as details_count')
            ->selectRaw('COALESCE(detail_totals.total_dpp, 0) as total_dpp')
            ->selectRaw('COALESCE(detail_totals.total_disc, 0) as total_disc')
            ->selectRaw('COALESCE(detail_totals.total_ppn, 0) as total_ppn')
            ->selectRaw('COALESCE(detail_totals.grand_total, 0) as grand_total')
            ->latest()
            ->get();
        $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];

        return view('sales-orders.index', compact('salesOrders', 'statusOptions'));
    }

    public function create(): View
    {
        return view('sales-orders.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSalesOrder($request);

        DB::transaction(function () use ($validated): void {
            $salesOrder = SalesOrder::create([
                'customer_id' => $validated['customer_id'],
                'doc_no' => $this->generateDocNo(),
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $salesOrder->details()->createMany($details);
            StockMutationSync::syncSalesOrder($salesOrder->fresh('details'));
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', 'Sales Order berhasil ditambahkan.');
    }

    public function edit(SalesOrder $salesOrder): View
    {
        return view('sales-orders.edit', array_merge(
            [
                'salesOrder' => $salesOrder->load('details'),
                'docNo' => $salesOrder->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $validated = $this->validateSalesOrder($request);

        DB::transaction(function () use ($salesOrder, $validated): void {
            $salesOrder->update([
                'customer_id' => $validated['customer_id'],
                'status' => $validated['status'],
            ]);

            $salesOrder->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $salesOrder->details()->createMany($details);
            StockMutationSync::syncSalesOrder($salesOrder->fresh('details'));
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', 'Sales Order berhasil diubah.');
    }

    public function destroy(SalesOrder $salesOrder): RedirectResponse
    {
        try {
            DB::transaction(function () use ($salesOrder): void {
                StockMutationSync::clearTransaction('sales_order', (int) $salesOrder->id);
                $salesOrder->delete();
            });

            return redirect()
                ->route('sales-orders.index')
                ->with('success', 'Sales Order berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('sales-orders.index')
                ->with('error', 'Sales Order tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:sales_order_head,id'],
            'status' => ['required', 'in:draft,approved,pending,cancelled,post'],
        ]);

        DB::transaction(function () use ($validated): void {
            SalesOrder::query()
                ->whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);

            SalesOrder::query()
                ->whereIn('id', $validated['ids'])
                ->with('details')
                ->get()
                ->each(fn (SalesOrder $salesOrder) => StockMutationSync::syncSalesOrder($salesOrder));
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', count($validated['ids']).' Sales Order berhasil diubah status.');
    }

    protected function validateSalesOrder(Request $request): array
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'status' => ['required', 'string', 'max:50'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $validated['details'] = $this->applySalesPriceAmounts(
            (int) $validated['customer_id'],
            $validated['details']
        );

        return $validated;
    }

    protected function formOptions(): array
    {
        return [
            'customers' => Customer::query()
                ->with('groupCustomer:id,kode,nama')
                ->orderBy('nama')
                ->get(['id', 'nama', 'group_customer_id']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'salesPrices' => SalesPrice::query()
                ->orderByDesc('berlaku_mulai')
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'gorup_customer_id', 'harga', 'berlaku_mulai', 'berlaku_sampai']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('sales_order_head', 'SO', 'J');
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed, dpp:mixed, ppn?:mixed, disc?:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function applySalesPriceAmounts(int $customerId, array $details): array
    {
        $groupCustomerId = Customer::query()->whereKey($customerId)->value('group_customer_id');

        if (! $groupCustomerId) {
            return $details;
        }

        $today = Carbon::today()->toDateString();
        $barangIds = collect($details)
            ->pluck('barang_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $prices = SalesPrice::query()
            ->where('gorup_customer_id', $groupCustomerId)
            ->whereIn('barang_id', $barangIds->all())
            ->where(function ($query) use ($today) {
                $query->whereNull('berlaku_mulai')
                    ->orWhere('berlaku_mulai', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('berlaku_sampai')
                    ->orWhere('berlaku_sampai', '>=', $today);
            })
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->get(['barang_id', 'harga'])
            ->unique('barang_id')
            ->keyBy('barang_id');

        return collect($details)->map(function (array $detail) use ($prices): array {
            $barangId = (int) ($detail['barang_id'] ?? 0);
            $price = $prices->get($barangId);

            $normalized = [
                'barang_id' => $barangId,
                'qty' => (float) ($detail['qty'] ?? 0),
                'dpp' => (float) ($detail['dpp'] ?? 0),
                'ppn' => (float) ($detail['ppn'] ?? 11),
                'disc' => (float) ($detail['disc'] ?? 0),
            ];

            if ($price) {
                $normalized['dpp'] = round($normalized['qty'] * (float) $price->harga, 2);
            }

            return $normalized;
        })->all();
    }
}
