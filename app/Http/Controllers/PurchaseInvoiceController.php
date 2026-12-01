<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Pembelian;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchasePrice;
use App\Support\DocumentNumberGenerator;
use App\Support\TransactionEditLock;
use App\Support\StockMutationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseInvoiceController extends Controller
{
    public function index(): View
    {
        $detailTotals = DB::table('pembelian_invoice_detail')
            ->selectRaw("
                pembelian_invoice_head_id,
                COUNT(*) as detail_rows,
                COALESCE(SUM(dpp), 0) as total_dpp,
                COALESCE(SUM(dpp * disc / 100), 0) as total_disc,
                COALESCE(SUM((dpp - (dpp * disc / 100)) * ppn / 100), 0) as total_ppn,
                COALESCE(SUM(total), 0) as grand_total
            ")
            ->groupBy('pembelian_invoice_head_id');

        $purchaseInvoices = PurchaseInvoice::query()
            ->with(['purchaseOrder.supplier'])
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('detail_totals.pembelian_invoice_head_id', '=', 'pembelian_invoice_head.id');
            })
            ->select('pembelian_invoice_head.*')
            ->selectRaw('COALESCE(detail_totals.detail_rows, 0) as details_count')
            ->selectRaw('COALESCE(detail_totals.total_dpp, 0) as total_dpp')
            ->selectRaw('COALESCE(detail_totals.total_disc, 0) as total_disc')
            ->selectRaw('COALESCE(detail_totals.total_ppn, 0) as total_ppn')
            ->selectRaw('COALESCE(detail_totals.grand_total, 0) as grand_total')
            ->latest()
            ->get();
        $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];

        return view('purchase-invoices.index', compact('purchaseInvoices', 'statusOptions'));
    }

    public function create(): View
    {
        return view('purchase-invoices.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions(null)
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePurchaseInvoice($request, null);
        $this->validatePriceAgainstItem($validated['details']);

        DB::transaction(function () use ($validated): void {
            $purchaseOrder = PurchaseOrder::find($validated['purchase_order_head_id']);
            $overdueDate = null;
            if ($purchaseOrder && $purchaseOrder->payment_term) {
                $termDays = (int) $purchaseOrder->payment_term;
                $overdueDate = now()->addDays($termDays)->format('Y-m-d');
            }

            $purchaseInvoice = PurchaseInvoice::create([
                'purchase_order_head_id' => $validated['purchase_order_head_id'],
                'doc_no' => $this->generateDocNo(),
                'status' => 'draft',
                'overdue_date' => $overdueDate,
            ]);

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'hargabeli_id' => $detail['hargabeli_id'] ?? null,
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseInvoice->details()->createMany($details);

            if (in_array($validated['status'] ?? 'draft', ['approved', 'post'], true)) {
                $this->markPurchaseOrdersAsPosted([$validated['purchase_order_head_id']]);
            }

            StockMutationSync::syncPurchaseInvoice($purchaseInvoice->fresh('details'));
            $this->syncFinalPurchasesFromInvoices([$purchaseInvoice->id]);
        });

        return redirect()
            ->route('purchase-invoices.index')
            ->with('success', 'Invoice Pembelian berhasil ditambahkan.');
    }

    public function edit(PurchaseInvoice $purchaseInvoice): View
    {
        TransactionEditLock::ensureEditable($purchaseInvoice->status);

        return view('purchase-invoices.edit', array_merge(
            [
                'purchaseInvoice' => $purchaseInvoice->load('details'),
                'docNo' => $purchaseInvoice->doc_no,
            ],
            $this->formOptions($purchaseInvoice->purchase_order_head_id, $purchaseInvoice->id)
        ));
    }

    public function update(Request $request, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        DB::transaction(function () use ($request, $purchaseInvoice): void {
            $purchaseInvoice = PurchaseInvoice::query()->lockForUpdate()->findOrFail($purchaseInvoice->getKey());
            TransactionEditLock::ensureEditable($purchaseInvoice->status);

            $validated = $this->validatePurchaseInvoice($request, $purchaseInvoice);
            $this->validatePriceAgainstItem($validated['details']);

            $purchaseOrder = PurchaseOrder::find($validated['purchase_order_head_id']);
            $overdueDate = null;
            if ($purchaseOrder && $purchaseOrder->payment_term) {
                $termDays = (int) $purchaseOrder->payment_term;
                // Base it on invoice created_at instead of now() when updating
                $overdueDate = $purchaseInvoice->created_at->copy()->addDays($termDays)->format('Y-m-d');
            }

            $purchaseInvoice->update([
                'purchase_order_head_id' => $validated['purchase_order_head_id'],
                'status' => $validated['status'],
                'overdue_date' => $overdueDate,
            ]);

            $purchaseInvoice->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'hargabeli_id' => $detail['hargabeli_id'] ?? null,
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseInvoice->details()->createMany($details);

            if (in_array($validated['status'], ['approved', 'post'], true)) {
                $this->markPurchaseOrdersAsPosted([$validated['purchase_order_head_id']]);
            }

            StockMutationSync::syncPurchaseInvoice($purchaseInvoice->fresh('details'));
            $this->syncFinalPurchasesFromInvoices([$purchaseInvoice->id]);
        });

        return redirect()
            ->route('purchase-invoices.index')
            ->with('success', 'Invoice Pembelian berhasil diubah.');
    }

    public function destroy(PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        try {
            DB::transaction(function () use ($purchaseInvoice): void {
                $purchaseInvoice = PurchaseInvoice::query()->lockForUpdate()->findOrFail($purchaseInvoice->id);
                TransactionEditLock::ensureDeletable($purchaseInvoice->status);
                $this->deleteLinkedPurchases([$purchaseInvoice->id]);

                $purchaseInvoice->delete();
            });

            return redirect()
                ->route('purchase-invoices.index')
                ->with('success', 'Invoice Pembelian berhasil dihapus.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('purchase-invoices.index')
                ->with('error', 'Invoice Pembelian tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pembelian_invoice_head,id'],
            'status' => ['required', Rule::in(['draft', 'approved', 'pending', 'cancelled', 'post'])],
        ]);

        DB::transaction(function () use ($validated): void {
            TransactionEditLock::ensureBulkEditable(PurchaseInvoice::query(), $validated['ids']);

            $purchaseOrderIds = PurchaseInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->pluck('purchase_order_head_id')
                ->filter()
                ->all();

            PurchaseInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);

            if (in_array($validated['status'], ['approved', 'post'], true)) {
                $this->markPurchaseOrdersAsPosted($purchaseOrderIds);
            }

            PurchaseInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->with('details')
                ->get()
                ->each(fn (PurchaseInvoice $purchaseInvoice) => StockMutationSync::syncPurchaseInvoice($purchaseInvoice));

            $this->syncFinalPurchasesFromInvoices($validated['ids']);
        });

        return redirect()
            ->route('purchase-invoices.index')
            ->with('success', count($validated['ids']).' Invoice Pembelian berhasil diubah status.');
    }

    protected function validatePurchaseInvoice(Request $request, ?PurchaseInvoice $purchaseInvoice): array
    {
        $currentInvoiceId = $purchaseInvoice?->id;
        $currentPurchaseOrderId = $purchaseInvoice?->purchase_order_head_id;

        $validated = $request->validate([
            'purchase_order_head_id' => [
                'required',
                Rule::exists('purchase_order_head', 'id')
                    ->where(function ($query) use ($currentInvoiceId, $currentPurchaseOrderId) {
                        $query->whereNull('deleted_at')
                            ->where(function ($purchaseOrderQuery) use ($currentInvoiceId, $currentPurchaseOrderId) {
                                if ($currentPurchaseOrderId) {
                                    $purchaseOrderQuery->where('purchase_order_head.id', $currentPurchaseOrderId)
                                        ->orWhere(function ($availablePurchaseOrderQuery) use ($currentInvoiceId) {
                                            $availablePurchaseOrderQuery->where('status', 'approved')
                                                ->whereNotExists(function ($subQuery) use ($currentInvoiceId) {
                                                    $subQuery->selectRaw('1')
                                                        ->from('pembelian_invoice_head')
                                                        ->whereColumn('pembelian_invoice_head.purchase_order_head_id', 'purchase_order_head.id')
                                                        ->whereNull('pembelian_invoice_head.deleted_at');

                                                    if ($currentInvoiceId) {
                                                        $subQuery->where('pembelian_invoice_head.id', '!=', $currentInvoiceId);
                                                    }
                                                });
                                        });

                                    return;
                                }

                                $purchaseOrderQuery->where('status', 'approved')
                                    ->whereNotExists(function ($subQuery) use ($currentInvoiceId) {
                                        $subQuery->selectRaw('1')
                                            ->from('pembelian_invoice_head')
                                            ->whereColumn('pembelian_invoice_head.purchase_order_head_id', 'purchase_order_head.id')
                                            ->whereNull('pembelian_invoice_head.deleted_at');

                                        if ($currentInvoiceId) {
                                            $subQuery->where('pembelian_invoice_head.id', '!=', $currentInvoiceId);
                                        }
                                    });
                            });
                    }),
            ],
            'status' => ['required', Rule::in(['draft', 'approved', 'pending', 'cancelled', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.hargabeli_id' => ['nullable', 'exists:harga_beli,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $validated['details'] = $this->normalizeDetailsFromPurchaseOrder(
            (int) $validated['purchase_order_head_id'],
            $validated['details']
        );
        $validated['details'] = $this->applyPurchasePriceAmounts($validated['details']);

        if (empty($validated['details'])) {
            throw ValidationException::withMessages([
                'purchase_order_head_id' => ['Purchase Order tidak memiliki detail barang untuk Invoice Pembelian.'],
            ]);
        }

        $hasInvalidDetail = collect($validated['details'])->contains(
            fn (array $detail) => (float) ($detail['qty'] ?? 0) <= 0
        );

        if ($hasInvalidDetail) {
            throw ValidationException::withMessages([
                'details' => ['Semua barang pada Purchase Order harus diisi qty invoice lebih dari 0.'],
            ]);
        }

        return $validated;
    }

    protected function validatePriceAgainstItem(array $details): void
    {
        $priceIds = collect($details)
            ->pluck('hargabeli_id')
            ->filter()
            ->unique()
            ->values();

        if ($priceIds->isEmpty()) {
            return;
        }

        $prices = PurchasePrice::query()
            ->whereIn('id', $priceIds->all())
            ->get(['id', 'barang_id'])
            ->keyBy('id');

        foreach ($details as $index => $detail) {
            $priceId = $detail['hargabeli_id'] ?? null;

            if (!$priceId) {
                continue;
            }

            $price = $prices->get($priceId);

            if (!$price || (int) $price->barang_id !== (int) $detail['barang_id']) {
                throw ValidationException::withMessages([
                    "details.$index.hargabeli_id" => 'Harga beli harus sesuai dengan barang pada baris yang sama.',
                ]);
            }
        }
    }

    protected function formOptions(?int $currentPurchaseOrderId, ?int $currentPurchaseInvoiceId = null): array
    {
        return [
            'purchaseOrders' => PurchaseOrder::query()
                ->where(function ($query) use ($currentPurchaseOrderId) {
                    $query->where('status', 'approved');

                    if ($currentPurchaseOrderId) {
                        $query->orWhere('id', $currentPurchaseOrderId);
                    }
                })
                ->whereDoesntHave('purchaseInvoices', function ($query) use ($currentPurchaseInvoiceId, $currentPurchaseOrderId) {
                    $query->whereNull('deleted_at');

                    if ($currentPurchaseInvoiceId && $currentPurchaseOrderId) {
                        $query->where('id', '!=', $currentPurchaseInvoiceId);
                    }
                })
                ->with(['supplier:id,nama', 'details' => fn ($query) => $query->with('item:id,nama,sku')->orderBy('id')])
                ->orderByDesc('id')
                ->get(['id', 'doc_no', 'supplier_id', 'status', 'payment_term']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'purchasePrices' => PurchasePrice::query()
                ->orderBy('kode_harga')
                ->get(['id', 'barang_id', 'kode_harga', 'nominal', 'keterangan']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('pembelian_invoice_head', 'BINV', 'B');
    }

    /**
     * @param array<int, int|string|null> $purchaseOrderIds
     */
    private function markPurchaseOrdersAsPosted(array $purchaseOrderIds): void
    {
        $ids = collect($purchaseOrderIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        PurchaseOrder::query()
            ->whereIn('id', $ids)
            ->update(['status' => 'post']);
    }

    /**
     * @param array<int, int|string|null> $purchaseInvoiceIds
     */
    private function syncFinalPurchasesFromInvoices(array $purchaseInvoiceIds): void
    {
        $ids = collect($purchaseInvoiceIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        $invoices = PurchaseInvoice::query()
            ->with([
                'purchaseOrder:id,supplier_id',
                'details:id,pembelian_invoice_head_id,barang_id,qty,dpp,ppn,disc',
            ])
            ->select('pembelian_invoice_head.*')
            ->whereIn('id', $ids)
            ->get();

        $eligibleIds = $invoices
            ->whereIn('status', ['approved', 'post'])
            ->pluck('id')
            ->all();

        $this->deleteLinkedPurchases(array_diff($ids, $eligibleIds));

        $invoices
            ->whereIn('status', ['approved', 'post'])
            ->each(function (PurchaseInvoice $purchaseInvoice): void {
                $supplierId = (int) ($purchaseInvoice->purchaseOrder?->supplier_id ?? 0);

                if ($supplierId <= 0) {
                    return;
                }

                $payload = [
                    'supplier_id' => $supplierId,
                    'purchase_order_head_id' => $purchaseInvoice->purchase_order_head_id,
                    'purchase_invoice_head_id' => $purchaseInvoice->id,
                    'status' => 'post',
                    'overdue_date' => $purchaseInvoice->overdue_date,
                ];

                $pembelian = Pembelian::query()->firstOrNew([
                    'purchase_invoice_head_id' => $purchaseInvoice->id,
                ]);

                if (! $pembelian->exists) {
                    $payload['doc_no'] = DocumentNumberGenerator::next('pembelian_head', 'RKPB', 'B');
                }

                $pembelian->fill($payload);
                $pembelian->save();

                $details = $purchaseInvoice->details->map(function ($detail): array {
                    return [
                        'barang_id' => $detail->barang_id,
                        'qty' => $detail->qty,
                        'dpp' => $detail->dpp,
                        'ppn' => $detail->ppn ?? 11,
                        'disc' => $detail->disc ?? 0,
                    ];
                })->all();

                $pembelian->details()->delete();
                $pembelian->details()->createMany($details);
            });
    }

    /**
     * @param array<int, array{barang_id:mixed, hargabeli_id?:mixed, qty:mixed, dpp:mixed, ppn?:mixed, disc?:mixed}> $details
     * @return array<int, array{barang_id:int, hargabeli_id:mixed, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function normalizeDetailsFromPurchaseOrder(int $purchaseOrderId, array $details): array
    {
        $purchaseOrderDetails = DB::table('purchase_order_detail')
            ->where('purchase_order_head_id', $purchaseOrderId)
            ->select('barang_id', DB::raw('SUM(qty) as qty_po'))
            ->groupBy('barang_id')
            ->get();

        $allowedBarangIds = $purchaseOrderDetails
            ->pluck('barang_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $inputByBarang = collect($details)
            ->keyBy(fn (array $detail) => (int) ($detail['barang_id'] ?? 0));

        $normalized = [];
        foreach ($allowedBarangIds as $barangId) {
            $detail = $inputByBarang->get($barangId, []);
            $normalized[] = [
                'barang_id' => $barangId,
                'hargabeli_id' => $detail['hargabeli_id'] ?? null,
                'qty' => (float) ($detail['qty'] ?? 0),
                'dpp' => (float) ($detail['dpp'] ?? 0),
                'ppn' => (float) ($detail['ppn'] ?? 11),
                'disc' => (float) ($detail['disc'] ?? 0),
            ];
        }

        return $normalized;
    }

    /**
     * @param array<int, array{barang_id:int, hargabeli_id:mixed, qty:float, dpp:float, ppn:float, disc:float}> $details
     * @return array<int, array{barang_id:int, hargabeli_id:mixed, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function applyPurchasePriceAmounts(array $details): array
    {
        $priceIds = collect($details)
            ->pluck('hargabeli_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($priceIds->isEmpty()) {
            return $details;
        }

        $prices = PurchasePrice::query()
            ->whereIn('id', $priceIds->all())
            ->get(['id', 'nominal'])
            ->keyBy('id');

        return collect($details)->map(function (array $detail) use ($prices): array {
            $price = $prices->get((int) ($detail['hargabeli_id'] ?? 0));

            if (! $price) {
                return $detail;
            }

            $detail['dpp'] = round((float) $detail['qty'] * (float) $price->nominal, 2);

            return $detail;
        })->all();
    }

    private function deleteLinkedPurchases(array $invoiceIds): void
    {
        $purchases = Pembelian::whereIn('purchase_invoice_head_id', $invoiceIds)->orderBy('id')->lockForUpdate()->get();
        foreach ($purchases as $purchase) {
            TransactionEditLock::ensureDeletable($purchase->status);
            $purchase->delete();
        }
    }
}
