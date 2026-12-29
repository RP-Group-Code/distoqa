<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\BranchData;
use App\Support\UserActivityRecorder;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackUserActivity
{
    private const DOCUMENTS = [
        'sales-orders' => ['sales_order_head', 'SO'],
        'delivery-receipts' => ['delivery_receipts', 'Konfirmasi Penerimaan'],
        'mobile.sales-orders' => ['sales_order_head', 'SO'],
        'deliveries' => ['delivery_head', 'DO'],
        'warehouse-loads' => ['load_barang_head', 'Load Barang'],
        'sales-invoices' => ['sales_invoice_head', 'Sales Invoice'],
        'penjualans' => ['penjualan_head', 'Penjualan'],
        'purchase-orders' => ['purchase_order_head', 'PO'],
        'purchase-invoices' => ['pembelian_invoice_head', 'Purchase Invoice'],
        'good-stocks' => ['good_stok', 'Good Stock'],
        'bad-stocks' => ['bad_stok', 'Bad Stock'],
        'return-stocks' => ['retur_stok', 'Retur Stock'],
        'stocks' => ['stok_barang', 'Saldo Stok'],
    ];

    private const MENU_LABELS = [
        'dashboard' => 'Dashboard',
        'mobile.dashboard' => 'Dashboard Mobile',
        'mobile.profile' => 'Profil Mobile',
        'mobile.listing' => 'Data Mobile',
        'mobile.letters' => 'Administrasi Surat',
        'mobile.sales-orders' => 'Sales Order Mobile',
        'human-capital.letters' => 'Surat HC',
        'human-capital.users' => 'Manage User',
        'human-capital.employees' => 'Manage Pegawai',
        'human-capital.positions' => 'Manage Jabatan',
        'human-capital.branches' => 'E-Branch',
        'human-capital.transfers' => 'Employment Lifecycle',
        'human-capital.profile-changes' => 'Manager Self-Service (MSS)',
        'human-capital.organization-chart' => 'Struktur Organisasi',
        'user-logs' => 'Log Aktivitas User',
        'sales-orders' => 'Sales Order',
        'delivery-receipts' => 'Konfirmasi Penerimaan',
        'deliveries' => 'Delivery Order',
        'warehouse-loads' => 'Load Barang',
        'sales-invoices' => 'Sales Invoice',
        'penjualans' => 'Penjualan',
        'purchase-orders' => 'Purchase Order',
        'purchase-invoices' => 'Purchase Invoice',
        'good-stocks' => 'Good Stock',
        'bad-stocks' => 'Bad Stock',
        'return-stocks' => 'Retur Stock',
        'stocks' => 'Saldo Stok',
        'profile' => 'Profil',
    ];

    private const ACTION_LABELS = [
        'index' => 'Lihat Daftar',
        'show' => 'Lihat Detail',
        'create' => 'Buka Form Tambah',
        'store' => 'Create / Simpan',
        'edit' => 'Buka Form Ubah',
        'update' => 'Update / Ubah',
        'destroy' => 'Delete / Hapus',
        'bulk-status' => 'Update Status',
        'approve' => 'Approve / Setujui',
        'review' => 'Tinjau',
        'print' => 'Cetak',
        'download' => 'Unduh PDF',
        'import' => 'Impor Data',
        'export' => 'Ekspor Data',
        'listing' => 'Lihat Data',
        'profile' => 'Lihat Profil',
        'dashboard' => 'Buka Dashboard',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('user_activity_documents', []);
        $recorder = app(UserActivityRecorder::class);
        $before = $request->user();
        if ($before instanceof User && ! $request->routeIs('user-activity.heartbeat')) {
            $recorder->touch($before, $request);
        }
        $response = $next($request);
        $user = $request->user();
        $newFlash = $request->hasSession() ? $request->session()->get('_flash.new', []) : [];
        if (! $user instanceof User || $response->getStatusCode() >= 400
            || array_intersect(['errors', 'error'], $newFlash)) {
            return $response;
        }

        if (! $before instanceof User && ! $request->routeIs('user-activity.heartbeat')) {
            $recorder->touch($user, $request);
        }
        $this->recordPageActivity($user, $request, $response, $recorder);
        $context = self::context($request);
        if (! $context) {
            return $response;
        }
        [$table, $label, $operation] = $context;
        try {
            if (! $recorder->available()) {
                return $response;
            }
            $documents = $request->attributes->get('user_activity_documents', []);
            if ($operation === 'update' && $documents === []) {
                // Detail-only edits can leave the header unchanged, so no header "updated" event fires.
                $bound = collect($request->route()->parameters())->first(fn ($value) => $value instanceof Model && $value->getTable() === $table);
                $record = $bound ? BranchData::table($table)->where('cabang_id', $user->cabang_id)->find($bound->getKey()) : null;
                if ($record) {
                    $documents[$record->id] = self::document($table, $record);
                }
            }
            if ($operation === 'bulk-status') {
                $ids = array_filter((array) $request->input('ids', []), fn ($id) => is_scalar($id) && ctype_digit((string) $id));
                $documents = BranchData::table($table)->where('cabang_id', $user->cabang_id)->whereIn('id', $ids)
                    ->get()->mapWithKeys(fn ($record) => [$record->id => self::document($table, $record)])->all();
            } elseif ($operation !== 'destroy') {
                // Discard model events from a transaction attempt that rolled back and was retried.
                $committedIds = BranchData::table($table)->where('cabang_id', $user->cabang_id)
                    ->whereIn('id', array_keys($documents))->pluck('id')->all();
                $documents = array_intersect_key($documents, array_flip($committedIds));
            }
            $verb = ['store' => 'Created', 'update' => 'Updated', 'destroy' => 'Deleted', 'bulk-status' => 'Updated Status'][$operation];
            $recorder->transaction($user, $request, $verb.' '.$label, array_values($documents));
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }

    public static function capture(string $event, mixed $record): void
    {
        $request = request();
        $context = self::context($request);
        if (! $context || ! $record instanceof Model || $record->getTable() !== $context[0]) {
            return;
        }
        $expected = ['store' => 'created', 'update' => 'updated', 'destroy' => 'deleted'][$context[2]] ?? null;
        if ($event !== $expected || (int) $record->cabang_id !== (int) $request->user()?->cabang_id) {
            return;
        }
        $documents = $request->attributes->get('user_activity_documents', []);
        $documents[$record->getKey()] = self::document($record->getTable(), $record);
        $request->attributes->set('user_activity_documents', $documents);
    }

    private function recordPageActivity(User $user, Request $request, Response $response, UserActivityRecorder $recorder): void
    {
        if ($request->expectsJson() || $request->is('api/*', 'livewire/*')
            || $request->routeIs('user-activity.heartbeat', 'logout', 'login', 'password.*', 'two-factor.*', 'verification.*', 'sanctum.*', 'letters.verify')) {
            return;
        }
        $routeName = (string) $request->route()?->getName();
        if ($routeName === '' || ! $recorder->available()) {
            return;
        }
        // Only record final 2xx GET views or successful mutating actions.
        if ($request->isMethod('GET') && $response->getStatusCode() >= 300) {
            return;
        }

        [$menu, $action] = $this->describeActivity($request, $routeName);
        if ($request->isMethod('GET') && $request->hasSession()) {
            $sig = $routeName.'|'.($request->route('section') ?? '');
            $last = $request->session()->get('user_activity_last_view');
            if (is_array($last) && ($last['sig'] ?? null) === $sig && (time() - (int) ($last['at'] ?? 0)) < 10) {
                return;
            }
            $request->session()->put('user_activity_last_view', ['sig' => $sig, 'at' => time()]);
        }
        $recorder->activity($user, $request, $action, $menu, $routeName);
    }

    private function describeActivity(Request $request, string $routeName): array
    {
        if (isset(self::MENU_LABELS[$routeName])) {
            return [self::MENU_LABELS[$routeName], self::ACTION_LABELS[$routeName] ?? 'Lihat'];
        }
        $separator = strrpos($routeName, '.');
        $prefix = $separator !== false ? substr($routeName, 0, $separator) : $routeName;
        $operation = $separator !== false ? substr($routeName, $separator + 1) : '';
        $menu = self::MENU_LABELS[$prefix] ?? ucwords(str_replace(['.', '-', '_'], ' ', $prefix));
        if ($routeName === 'mobile.listing' && is_string($request->route('section'))) {
            $menu .= ' ('.ucwords(str_replace(['-', '_'], ' ', $request->route('section'))).')';
        }
        $action = self::ACTION_LABELS[$operation] ?? match ($request->method()) {
            'POST' => 'Create / Simpan',
            'PUT', 'PATCH' => 'Update / Ubah',
            'DELETE' => 'Delete / Hapus',
            default => 'Lihat',
        };

        return [$menu, $action];
    }

    private static function context(Request $request): ?array
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return null;
        }
        $route = (string) $request->route()?->getName();
        $separator = strrpos($route, '.');
        if ($separator === false) {
            return null;
        }
        $prefix = substr($route, 0, $separator);
        $operation = substr($route, $separator + 1);

        return isset(self::DOCUMENTS[$prefix]) && in_array($operation, ['store', 'update', 'destroy', 'bulk-status'], true)
            ? [...self::DOCUMENTS[$prefix], $operation] : null;
    }

    private static function document(string $table, object $record): array
    {
        return [
            'table' => $table, 'id' => $record->id,
            'doc_no' => mb_substr((string) ($record->doc_no ?? '#'.$record->id), 0, 255),
            'status' => mb_substr((string) ($record->status ?? $record->payment_status ?? ''), 0, 30),
        ];
    }
}
