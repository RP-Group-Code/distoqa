<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\BranchData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchTransactionController extends Controller
{
    private const DASHBOARD_PERIODS = [
        'yoy' => ['label' => 'YOY', 'description' => 'Tahun berjalan vs periode yang sama tahun lalu'],
        'last_month' => ['label' => 'Last 1 Month', 'description' => '30 hari terakhir vs 30 hari sebelumnya'],
        'mom' => ['label' => 'MOM', 'description' => 'Bulan penuh terakhir vs satu bulan sebelumnya'],
        'mtd' => ['label' => 'MTD', 'description' => 'Awal bulan sampai hari ini vs rentang hari yang sama bulan lalu'],
    ];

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

        $types = $this->types($request->user());
        $canFinance = isset($types['penjualan_head']);
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(array_keys(self::DASHBOARD_PERIODS))],
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(array_keys($types))],
            'tab' => ['nullable', Rule::in($canFinance ? ['aktivitas', 'piutang', 'hutang'] : ['aktivitas'])],
        ]);
        $selectedPeriod = $filters['period'] ?? 'mtd';
        $periodPresets = self::DASHBOARD_PERIODS;
        [$start, $end, $previousStart, $previousEnd] = $this->dashboardPeriod($selectedPeriod);
        $search = trim($filters['q'] ?? '');
        $selectedType = $filters['jenis'] ?? null;
        $tab = $filters['tab'] ?? 'aktivitas';
        $analytics = $this->analytics($types, $start, $end, $previousStart, $previousEnd);
        $activity = collect();
        $documents = collect();
        $balances = null;
        $total = 0;
        if (BranchData::id() !== null) {
            $query = $this->activityQuery($types)->whereBetween('transaksi_cabang.created_at', [$start, $end]);
            $total = (clone $query)->count();
            if ($tab === 'aktivitas') {
                $activity = $query->when($selectedType, fn ($query) => $query->where('transaksi_cabang.jenis', $selectedType))
                    ->when($search !== '', function (Builder $query) use ($search, $types) {
                        $query->where(function (Builder $query) use ($search, $types) {
                            $query->where('users.name', 'like', '%'.$search.'%');
                            foreach (array_keys($types) as $table) {
                                if (! isset(self::DETAILS[$table])) {
                                    continue;
                                }
                                $query->orWhere(fn ($entry) => $entry->where('transaksi_cabang.jenis', $table)
                                    ->whereExists($this->documentQuery($table)->selectRaw('1')
                                        ->whereColumn($table.'.id', 'transaksi_cabang.dokumen_id')->where($table.'.doc_no', 'like', '%'.$search.'%')));
                            }
                        });
                    })->latest('transaksi_cabang.created_at')->orderByDesc('transaksi_cabang.id')->paginate(10)->withQueryString();
                $documents = $this->documents($activity->getCollection());
            } else {
                $balances = $this->balanceQuery($tab)->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('party.nama', 'like', '%'.$search.'%')->orWhere('invoice.doc_no', 'like', '%'.$search.'%');
                }))->select('ledger.id', 'ledger.amount', 'ledger.paid_amount', 'party.nama', 'invoice.doc_no', 'ledger.updated_at')
                    ->selectRaw('ledger.amount - ledger.paid_amount as balance')
                    ->orderByDesc('balance')->orderByDesc('ledger.id')->paginate(10)->withQueryString();
            }
        }

        return view('dashboard', compact('total', 'activity', 'types', 'documents', 'analytics', 'start', 'end', 'previousStart', 'previousEnd', 'selectedPeriod', 'periodPresets', 'search', 'selectedType', 'tab', 'balances'));
    }

    private function dashboardPeriod(string $period): array
    {
        $today = CarbonImmutable::today();
        $lastMonth = $today->subMonthNoOverflow();

        return match ($period) {
            'yoy' => [$today->startOfYear(), $today->endOfDay(), $today->subYearNoOverflow()->startOfYear(), $today->subYearNoOverflow()->endOfDay()],
            'last_month' => [$today->subDays(29), $today->endOfDay(), $today->subDays(59), $today->subDays(30)->endOfDay()],
            'mom' => [$lastMonth->startOfMonth(), $lastMonth->endOfMonth(), $lastMonth->subMonthNoOverflow()->startOfMonth(), $lastMonth->subMonthNoOverflow()->endOfMonth()],
            default => [$today->startOfMonth(), $today->endOfDay(), $lastMonth->startOfMonth(), $lastMonth->endOfDay()],
        };
    }

    private function analytics(array $types, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $previousStart, CarbonImmutable $previousEnd): array
    {
        $monthly = $start->diffInDays($end->startOfDay()) > 61;
        $trend = [];
        for ($day = $monthly ? $start->startOfMonth() : $start; $day->lessThanOrEqualTo($end); $day = $monthly ? $day->addMonth() : $day->addDay()) {
            $trend[$day->format($monthly ? 'Y-m' : 'Y-m-d')] = [
                'label' => $day->format($monthly ? 'M Y' : 'd M'), 'sales' => 0.0, 'purchases' => 0.0,
            ];
        }
        $result = ['cards' => [], 'trend' => [], 'composition' => [], 'loadStatuses' => [], 'monthly' => $monthly];
        if (BranchData::id() === null) {
            return $result;
        }
        foreach ([
            ['penjualan_head', 'penjualan_detail', 'penjualan_head_id', 'sales', 'Penjualan', 'penjualans.index', '#10b981'],
            ['pembelian_head', 'pembelian_detail', 'pembelian_head_id', 'purchases', 'Pembelian', 'pembelians.index', '#6366f1'],
        ] as [$table, $details, $key, $metric, $label, $route, $color]) {
            if (! isset($types[$table])) {
                continue;
            }
            $daily = $this->documentQuery($table)->where($table.'.status', 'post')
                ->where(fn (Builder $query) => $query->whereBetween($table.'.created_at', [$start, $end])
                    ->orWhereBetween($table.'.created_at', [$previousStart, $previousEnd]))
                ->leftJoin($details.' as lines', 'lines.'.$key, '=', $table.'.id')
                ->selectRaw('DATE('.$table.'.created_at) as day, COUNT(DISTINCT '.$table.'.id) as documents, COALESCE(SUM(lines.total), 0) as amount')
                ->groupByRaw('DATE('.$table.'.created_at)')->get();
            $amount = 0.0;
            $previous = 0.0;
            $count = 0;
            foreach ($daily as $row) {
                if ($row->day < $start->toDateString()) {
                    $previous += (float) $row->amount;

                    continue;
                }
                $amount += (float) $row->amount;
                $count += (int) $row->documents;
                $bucket = $monthly ? substr($row->day, 0, 7) : $row->day;
                $trend[$bucket][$metric] += (float) $row->amount;
            }
            $result['cards'][$metric] = compact('label', 'amount', 'count', 'previous', 'route', 'color') + ['money' => true, 'note' => 'Dokumen berstatus post'];
            $result['composition'][] = compact('label', 'count', 'color');
        }
        if (isset($types['load_barang_head'])) {
            $statuses = $this->documentQuery('load_barang_head')->whereBetween('created_at', [$start, $end])
                ->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');
            $count = (int) $statuses->get('loaded', 0) + (int) $statuses->get('post', 0);
            $previous = $this->documentQuery('load_barang_head')->whereIn('status', ['loaded', 'post'])
                ->whereBetween('created_at', [$previousStart, $previousEnd])->count();
            $result['cards']['loads'] = [
                'label' => 'Load Barang', 'amount' => $count, 'count' => $count, 'previous' => $previous,
                'route' => 'warehouse-loads.index', 'color' => '#0ea5e9', 'money' => false, 'note' => 'Dokumen loaded / post',
            ];
            $result['composition'][] = ['label' => 'Load Barang', 'count' => $count, 'color' => '#0ea5e9'];
            $result['loadStatuses'] = $statuses->map(fn ($count, $status) => ['label' => $status, 'count' => (int) $count])->values()->all();
        }
        if (isset($types['sales_invoice_head'])) {
            foreach (['piutang' => ['Piutang', '#f59e0b'], 'hutang' => ['Hutang', '#f43f5e']] as $type => [$label, $color]) {
                $summary = $this->balanceQuery($type)->selectRaw('COUNT(*) as documents, COALESCE(SUM(ledger.amount - ledger.paid_amount), 0) as amount')->first();
                $result['cards'][$type] = [
                    'label' => $label, 'amount' => (float) $summary->amount, 'count' => (int) $summary->documents,
                    'previous' => null, 'route' => null, 'color' => $color, 'money' => true, 'note' => 'Saldo saat ini · semua periode',
                ];
            }
        }
        $result['trend'] = array_values($trend);

        return $result;
    }

    private function balanceQuery(string $type): Builder
    {
        [$table, $party, $partyKey, $invoice, $invoiceKey] = $type === 'piutang'
            ? ['piutang_customer', 'customer', 'customer_id', 'sales_invoice_head', 'sales_invoice_head_id']
            : ['hutang_supplier', 'supplier', 'supplier_id', 'pembelian_invoice_head', 'pembelian_invoice_head_id'];

        // These ledger tables are not included in BranchData::scope; scope every join explicitly.
        return DB::table($table.' as ledger')->where('ledger.cabang_id', BranchData::id())
            ->join($party.' as party', 'party.id', '=', 'ledger.'.$partyKey)->where('party.cabang_id', BranchData::id())
            ->leftJoin($invoice.' as invoice', 'invoice.id', '=', 'ledger.'.$invoiceKey)
            ->where(fn ($query) => $query->whereNull('ledger.'.$invoiceKey)
                ->orWhere(fn ($query) => $query->where('invoice.cabang_id', BranchData::id())->whereNull('invoice.deleted_at')))
            ->where('ledger.amount', '>', DB::raw('ledger.paid_amount'));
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
        return $activity->groupBy('jenis')->map(fn ($entries, $table) => $this->documentQuery($table)->whereIn('id', $entries->pluck('dokumen_id'))->get()->keyBy('id'));
    }
}
