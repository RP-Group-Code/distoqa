<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Models\Customer;
use App\Models\Penjualan;
use App\Models\SalesInvoice;
use App\Support\DocumentNumberGenerator;
use App\Support\TransactionEditLock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenjualanController extends Controller
{
    public function index(): View
    {
        $detailTotals = DB::table('penjualan_detail')
            ->selectRaw("
                penjualan_head_id,
                COUNT(*) as detail_rows,
                COALESCE(SUM(dpp), 0) as total_dpp,
                COALESCE(SUM(dpp * disc / 100), 0) as total_disc,
                COALESCE(SUM((dpp - (dpp * disc / 100)) * ppn / 100), 0) as total_ppn,
                COALESCE(SUM(total), 0) as grand_total
            ")
            ->groupBy('penjualan_head_id');

        $penjualans = Penjualan::query()
            ->with(['customer', 'salesInvoice'])
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('detail_totals.penjualan_head_id', '=', 'penjualan_head.id');
            })
            ->select('penjualan_head.*')
            ->selectRaw('COALESCE(detail_totals.detail_rows, 0) as details_count')
            ->selectRaw('COALESCE(detail_totals.total_dpp, 0) as total_dpp')
            ->selectRaw('COALESCE(detail_totals.total_disc, 0) as total_disc')
            ->selectRaw('COALESCE(detail_totals.total_ppn, 0) as total_ppn')
            ->selectRaw('COALESCE(detail_totals.grand_total, 0) as grand_total')
            ->latest()
            ->get();

        return view('penjualans.index', compact('penjualans'));
    }

    public function create(): View
    {
        return view('penjualans.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePenjualan($request);

        DB::transaction(function () use ($validated): void {
            $penjualan = Penjualan::create([
                'customer_id' => $validated['customer_id'],
                'sales_invoice_head_id' => $validated['sales_invoice_head_id'],
                'doc_no' => $this->generateDocNo(),
                'status' => $validated['status'],
            ]);

            $penjualan->details()->createMany($validated['details']);

            if ($validated['status'] === 'post') {
                $this->markSalesInvoicesAsPosted([$validated['sales_invoice_head_id']]);
            }
        });

        return redirect()
            ->route('penjualans.index')
            ->with('success', 'Data Penjualan berhasil ditambahkan.');
    }

    public function edit(Penjualan $penjualan): View
    {
        TransactionEditLock::ensureEditable($penjualan->status);

        return view('penjualans.edit', array_merge(
            [
                'penjualan' => $penjualan->load('details'),
                'docNo' => $penjualan->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, Penjualan $penjualan): RedirectResponse
    {
        DB::transaction(function () use ($request, $penjualan): void {
            $penjualan = Penjualan::query()->lockForUpdate()->findOrFail($penjualan->getKey());
            TransactionEditLock::ensureEditable($penjualan->status);

            $validated = $this->validatePenjualan($request);

            $penjualan->update([
                'customer_id' => $validated['customer_id'],
                'sales_invoice_head_id' => $validated['sales_invoice_head_id'],
                'status' => $validated['status'],
            ]);

            $penjualan->details()->delete();

            $penjualan->details()->createMany($validated['details']);

            if ($validated['status'] === 'post') {
                $this->markSalesInvoicesAsPosted([$validated['sales_invoice_head_id']]);
            }
        });

        return redirect()
            ->route('penjualans.index')
            ->with('success', 'Data Penjualan berhasil diubah.');
    }

    public function destroy(Penjualan $penjualan): RedirectResponse
    {
        try {
            DB::transaction(function () use ($penjualan): void {
                $penjualan = Penjualan::query()->lockForUpdate()->findOrFail($penjualan->id);
                TransactionEditLock::ensureDeletable($penjualan->status);
                $penjualan->delete();
            });

            return redirect()
                ->route('penjualans.index')
                ->with('success', 'Data Penjualan berhasil dihapus.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('penjualans.index')
                ->with('error', 'Data Penjualan tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validatePenjualan(Request $request): array
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'sales_invoice_head_id' => [
                'required',
                Rule::exists('sales_invoice_head', 'id')
                    ->where(fn ($query) => $query->where('payment_status', 'paid')->whereNull('deleted_at')),
            ],
            'status' => ['required', Rule::in(['draft', 'approved', 'pending', 'cancelled', 'post'])],
        ]);

        $validated['details'] = SalesInvoice::findOrFail($validated['sales_invoice_head_id'])->details()
            ->orderBy('id')->get()->map->saleLine()->all();

        $sourceCustomerId = BranchData::table('sales_invoice_head')
            ->where('id', $validated['sales_invoice_head_id'])
            ->where('payment_status', 'paid')
            ->whereNull('deleted_at')
            ->value('customer_id');

        if ((int) $sourceCustomerId !== (int) $validated['customer_id']) {
            throw ValidationException::withMessages([
                'customer_id' => ['Customer harus sama dengan customer pada Sales Invoice yang dipilih.'],
            ]);
        }

        if (empty($validated['details'])) {
            throw ValidationException::withMessages([
                'sales_invoice_head_id' => ['Sales Invoice tidak memiliki detail barang untuk Data Penjualan.'],
            ]);
        }

        return $validated;
    }

    protected function formOptions(): array
    {
        return [
            'customers' => Customer::query()
                ->with('groupCustomer:id,kode,nama')
                ->orderBy('nama')
                ->get(['id', 'nama', 'group_customer_id']),
            'salesInvoices' => SalesInvoice::query()
                ->where('payment_status', 'paid')
                ->with([
                    'warehouseLoad:id,doc_no',
                    'details' => fn ($query) => $query->with('item:id,nama,sku')->orderBy('id'),
                ])
                ->orderByDesc('id')
                ->get(['id', 'load_barang_head_id', 'doc_no', 'customer_id', 'payment_status']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('penjualan_head', 'RKPJ', 'J');
    }

    /**
     * @param array<int, int|string|null> $salesInvoiceIds
     */
    private function markSalesInvoicesAsPosted(array $salesInvoiceIds): void
    {
        $ids = collect($salesInvoiceIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        SalesInvoice::query()
            ->whereIn('id', $ids)
            ->update(['payment_status' => 'post']);
    }

}
