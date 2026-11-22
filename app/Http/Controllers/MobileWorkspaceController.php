<?php

namespace App\Http\Controllers;

use App\Models\BadStock;
use App\Models\Car;
use App\Models\Customer;
use App\Models\GoodStock;
use App\Models\Item;
use App\Models\ReturnStock;
use App\Models\WarehouseLoad;
use App\Support\MobileWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MobileWorkspaceController extends Controller
{
    public function dashboard(): View
    {
        return view('mobile.dashboard');
    }

    public function profile(Request $request): View
    {
        $user = $request->user()->loadMissing(['employee.jobPosition', 'officeBranch', 'appRole']);

        return view('mobile.profile', compact('user'));
    }

    public function listing(Request $request, string $section): View
    {
        $user = $request->user();
        $isSalesman = $user->hasAppRole('salesman');
        abort_if(($section === 'orders' && ! $isSalesman) || ($section === 'cars' && $isSalesman), 403);

        $stockTypes = [
            'good-stock' => ['Good Stock', GoodStock::class],
            'bad-stock' => ['Bad Stock', BadStock::class],
            'return-stock' => ['Retur', ReturnStock::class],
        ];

        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        [$title, $query, $searchColumns] = match ($section) {
            'orders' => ['Sales Order', MobileWorkspace::salesOrders($user)->with(['customer:id,nama'])->withCount('details')->latest('id'), ['doc_no']],
            'customers' => ['Customer', Customer::query()->orderBy('nama'), ['nama', 'kode']],
            'items' => ['Data Barang', Item::query()->with('satuan1:id,nama')->orderBy('nama'), ['nama', 'Kdbrg', 'sku']],
            'cars' => ['Mobil', Car::query()->where('driver_user_id', $user->id)->with('carType:id,nama')->orderBy('plat_nomor'), ['plat_nomor', 'nama']],
            'loads' => ['Load Barang', $this->loads($request, $isSalesman), ['doc_no']],
            default => ['Gudang', $stockTypes[$section][1]::query()->with(['item.satuan1', 'warehouse'])->latest('id'), []],
        };

        if ($search !== '') {
            if ($searchColumns === []) {
                $query->whereHas('item', fn (Builder $item) => $item->where('nama', 'like', '%'.$search.'%'));
            } else {
                $query->where(function (Builder $records) use ($search, $searchColumns) {
                    foreach ($searchColumns as $column) {
                        $records->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            }
        }

        $records = $query->paginate(15)->withQueryString();
        $stockTabs = array_map(fn (array $stock) => $stock[0], $stockTypes);

        return view('mobile.listing', compact('title', 'section', 'stockTabs', 'records', 'search', 'isSalesman'));
    }

    private function loads(Request $request, bool $isSalesman): Builder
    {
        $user = $request->user();
        $query = WarehouseLoad::query()->with(['warehouse', 'car'])->latest('id');
        if (!$isSalesman) {
            return $query->with(['deliveries.salesOrder.customer', 'delivery.salesOrder.customer', 'details.item.satuan1'])
                ->where('driver_user_id', $user->id);
        }

        $ownOrders = MobileWorkspace::salesOrders($user)->select('sales_order_head.id');
        $ownDeliveries = \App\Models\Delivery::query()->whereIn('sales_order_head_id', $ownOrders)->select('delivery_head.id');
        return $query->where(fn ($q) => $q->whereIn('load_barang_head.delivery_head_id', $ownDeliveries)
                ->orWhereHas('deliveries', fn ($do) => $do->whereIn('delivery_head.id', $ownDeliveries)))
            ->with([
                'delivery' => fn ($do) => $do->whereIn('delivery_head.id', $ownDeliveries)->with('salesOrder.customer'),
                'deliveries' => fn ($do) => $do->whereIn('delivery_head.id', $ownDeliveries)->with('salesOrder.customer'),
                'details' => fn ($lines) => $lines->where(fn ($q) => $q->whereIn('delivery_head_id', $ownDeliveries)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('delivery_head_id')->whereHas('warehouseLoad',
                        fn ($head) => $head->whereIn('delivery_head_id', $ownDeliveries))))->with('item.satuan1'),
            ]);
    }
}
