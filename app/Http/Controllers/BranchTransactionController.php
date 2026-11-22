<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\BranchData;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchTransactionController extends Controller
{
    private const DETAILS = [
        'purchase_order_head' => ['purchase_order_detail', 'purchase_order_head_id'],
        'pembelian_invoice_head' => ['pembelian_invoice_detail', 'pembelian_invoice_head_id'],
        'pembelian_head' => ['pembelian_detail', 'pembelian_head_id'],
        'sales_order_head' => ['sales_order_detail', 'sales_order_head_id'],
        'delivery_head' => ['delivery_detail', 'delivery_head_id'],
        'load_barang_head' => ['load_barang_detail', 'load_barang_head_id'],
        'sales_invoice_head' => ['sales_invoice_detail', 'sales_invoice_head_id'],
        'penjualan_head' => ['penjualan_detail', 'penjualan_head_id'],
    ];

    public function dashboard(Request $request): View|RedirectResponse
    {
        if ($request->user()->usesMobileWorkspace()) {
            return redirect()->route('mobile.dashboard');
        }

        if (BranchData::id() === null) {
            return view('dashboard', ['total' => 0, 'activity' => collect(), 'types' => [], 'documents' => collect()]);
        }

        $types = $this->types($request->user());
        $query = $this->activityQuery($types);
        $total = (clone $query)->count();
        $activity = $query->latest('transaksi_cabang.created_at')->orderByDesc('transaksi_cabang.id')->limit(8)->get();
        $documents = $this->documents($activity);

        return view('dashboard', compact('total', 'activity', 'types', 'documents'));
    }

    public function index(Request $request): View
    {
        abort_if(BranchData::id() === null || $request->user()->usesMobileWorkspace(), 403);
        $types = $this->types($request->user());
        $selectedType = $request->validate(['jenis' => ['nullable', Rule::in(array_keys($types))]])['jenis'] ?? null;
        $activity = $this->activityQuery($types)
            ->when($selectedType, fn ($query) => $query->where('transaksi_cabang.jenis', $selectedType))
            ->latest('transaksi_cabang.created_at')->orderByDesc('transaksi_cabang.id')->paginate(25)->withQueryString();
        $documents = $this->documents($activity->getCollection());

        return view('branch-transactions.index', compact('types', 'activity', 'documents', 'selectedType'));
    }

    public function show(Request $request, int $transaction): View
    {
        abort_if(BranchData::id() === null || $request->user()->usesMobileWorkspace(), 403);
        $types = $this->types($request->user());
        $entry = $this->activityQuery($types)->where('transaksi_cabang.id', $transaction)->first();
        abort_unless($entry, 404);

        $document = $this->documentQuery($entry->jenis)->find($entry->dokumen_id);
        abort_unless($document, 404);

        $detailTable = self::DETAILS[$entry->jenis] ?? null;
        $details = collect();
        if ($detailTable) {
            [$table, $foreignKey] = $detailTable;
            $details = BranchData::table($table)->where($foreignKey, $entry->dokumen_id)->orderBy('id')->get();
        }

        $label = $types[$entry->jenis][0];

        return view('branch-transactions.show', compact('entry', 'document', 'details', 'label'));
    }

    private function types(User $user): array
    {
        return array_filter(BranchData::DOCUMENTS, fn ($type) => $user->isAdmin() || $user->hasAppRole($type[1]));
    }

    private function activityQuery(array $types): Builder
    {
        return BranchData::table('transaksi_cabang')->whereIn('transaksi_cabang.jenis', array_keys($types))
            ->leftJoin('users', 'users.id', '=', 'transaksi_cabang.created_by')
            ->join('cabang', 'cabang.id', '=', 'transaksi_cabang.cabang_id')
            ->select('transaksi_cabang.*', 'users.name as penginput', 'cabang.nama as cabang')
            ->where(function (Builder $query) use ($types) {
                foreach (array_keys($types) as $table) {
                    $query->orWhere(fn ($entry) => $entry->where('transaksi_cabang.jenis', $table)
                        ->whereExists($this->documentQuery($table)->selectRaw('1')->whereColumn($table.'.id', 'transaksi_cabang.dokumen_id')));
                }
            });
    }

    private function documentQuery(string $table): Builder
    {
        return BranchData::table($table)->when(isset(self::DETAILS[$table]), fn ($query) => $query->whereNull($table.'.deleted_at'));
    }

    private function documents(Collection $activity): Collection
    {
        return $activity->groupBy('jenis')->map(fn ($entries, $table) =>
            $this->documentQuery($table)->whereIn('id', $entries->pluck('dokumen_id'))->get()->keyBy('id'));
    }
}
