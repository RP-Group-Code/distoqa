<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesPrice;
use App\Models\SalesOrder;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function index(): View
    {
        $salesOrders = SalesOrder::query()
            ->with(['customer'])
            ->withCount('details')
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
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', 'Sales Order berhasil diubah.');
    }

    public function destroy(SalesOrder $salesOrder): RedirectResponse
    {
        try {
            $salesOrder->delete();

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

        SalesOrder::query()
            ->whereIn('id', $validated['ids'])
            ->update(['status' => $validated['status']]);

        return redirect()
            ->route('sales-orders.index')
            ->with('success', count($validated['ids']).' Sales Order berhasil diubah status.');
    }

    protected function validateSalesOrder(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'status' => ['required', 'string', 'max:50'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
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
}
