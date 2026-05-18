<?php

namespace App\Http\Controllers;

use App\Models\GroupCustomer;
use App\Models\Item;
use App\Models\SalesPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesPriceController extends Controller
{
    public function index(): View
    {
        $salesPrices = SalesPrice::query()
            ->with(['item', 'groupCustomer'])
            ->latest()
            ->get();

        return view('sales-prices.index', compact('salesPrices'));
    }

    public function create(): View
    {
        return view('sales-prices.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSalesPrice($request);

        SalesPrice::create($validated);

        return redirect()
            ->route('sales-prices.index')
            ->with('success', 'Harga Jual berhasil ditambahkan.');
    }

    public function edit(SalesPrice $salesPrice): View
    {
        return view('sales-prices.edit', array_merge(
            ['salesPrice' => $salesPrice],
            $this->formOptions()
        ));
    }

    public function update(Request $request, SalesPrice $salesPrice): RedirectResponse
    {
        $validated = $this->validateSalesPrice($request);

        $salesPrice->update($validated);

        return redirect()
            ->route('sales-prices.index')
            ->with('success', 'Harga Jual berhasil diubah.');
    }

    public function destroy(SalesPrice $salesPrice): RedirectResponse
    {
        try {
            $salesPrice->delete();

            return redirect()
                ->route('sales-prices.index')
                ->with('success', 'Harga Jual berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('sales-prices.index')
                ->with('error', 'Harga Jual tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validateSalesPrice(Request $request): array
    {
        return $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gorup_customer_id' => ['nullable', 'exists:group_customer,id'],
            'harga' => ['required', 'numeric', 'min:0'],
            'berlaku_mulai' => ['nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
        ]);
    }

    protected function formOptions(): array
    {
        return [
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'groupCustomers' => GroupCustomer::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
        ];
    }
}
