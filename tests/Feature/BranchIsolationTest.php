<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BranchIsolationTest extends TestCase
{
    private int $palembang;
    private int $jakarta;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);
        DB::purge('sqlite');

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_05_01_131857_add_two_factor_columns_to_users_table.php',
            '2026_05_01_132139_create_teams_table.php',
            '2026_05_01_132140_create_team_user_table.php',
            '2026_05_01_132141_create_team_invitations_table.php',
            '2026_05_01_132212_create_permission_tables.php',
            '2026_05_01_140000_create_distribupro_tables.php',
            '2026_05_10_194500_add_username_to_users_table.php',
            '2026_05_10_230500_add_revisi_kolom_to_barang_table.php',
            '2026_05_13_000001_add_role_to_users_table.php',
            '2026_05_14_000004_create_harga_beli_table.php',
            '2026_05_17_000008_add_delivery_head_id_to_load_barang_head.php',
            '2026_06_06_000001_add_sales_flow_links.php',
            '2026_06_06_000002_expand_customer_and_salesman_master_data.php',
            '2026_06_13_130000_add_status_to_master_tables.php',
            '2026_06_15_090000_add_doc_no_to_stok_kartu_table.php',
            '2026_06_16_090000_create_pembelian_final_tables.php',
            '2026_06_16_164018_add_additional_columns_to_purchase_order_head_table.php',
            '2026_11_08_000001_create_human_capital_tables.php',
            '2026_11_08_000002_add_kategori_to_jabatan_table.php',
            '2026_11_08_000003_add_cabang_id_to_pegawai_table.php',
            '2026_11_21_000001_add_cabang_id_to_users_table.php',
            '2026_11_21_000002_create_gudang_cabang_table.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }

        $this->palembang = DB::table('cabang')->insertGetId(['kode' => '0021', 'nama' => 'Cabang Palembang']);
        $this->jakarta = DB::table('cabang')->insertGetId(['kode' => '0001', 'nama' => 'Cabang Jakarta']);
        DB::table('supplier')->insert(['kode' => 'SUP-LEGACY', 'nama' => 'Supplier Lama']);
        DB::table('gudang')->insert(['kode' => 'GDG-LEGACY', 'nama' => 'Gudang Lama']);
        $legacySupplier = DB::table('supplier')->where('kode', 'SUP-LEGACY')->value('id');
        $legacyOrder = DB::table('purchase_order_head')->insertGetId([
            'supplier_id' => $legacySupplier, 'doc_no' => 'PO-LAMA', 'cabang_id' => $this->jakarta,
        ]);
        DB::table('pembelian_invoice_head')->insert([
            'supplier_id' => $legacySupplier, 'doc_no' => 'INV-LAMA', 'purchase_order_head_id' => $legacyOrder,
        ]);

        (require database_path('migrations/2026_11_21_000003_scope_operations_to_branches.php'))->up();
        (require database_path('migrations/2026_11_22_000001_add_driver_assignments.php'))->up();
        (require database_path('migrations/2026_11_22_000002_add_departure_date_to_warehouse_loads.php'))->up();
        (require database_path('migrations/2026_11_22_000003_add_delivery_sources_to_warehouse_loads.php'))->up();
        (require database_path('migrations/2026_11_27_000001_add_unit_price_to_sales_order_detail.php'))->up();
        (require database_path('migrations/2026_11_27_000002_link_invoice_and_sale_lines_to_so_prices.php'))->up();
        $this->withoutMiddleware(EnsureTwoFactorEnabled::class);
        $this->withoutVite();
    }

    public function test_migration_uses_palembang_for_unassigned_data_and_preserves_linked_branch(): void
    {
        $this->assertDatabaseHas('supplier', ['kode' => 'SUP-LEGACY', 'cabang_id' => $this->palembang]);
        $this->assertDatabaseHas('gudang', ['kode' => 'GDG-LEGACY', 'cabang_id' => $this->palembang]);
        $this->assertDatabaseHas('purchase_order_head', ['doc_no' => 'PO-LAMA', 'cabang_id' => $this->jakarta]);
        $this->assertDatabaseHas('pembelian_invoice_head', ['doc_no' => 'INV-LAMA', 'cabang_id' => $this->jakarta]);
        $this->assertDatabaseHas('transaksi_cabang', ['jenis' => 'pembelian_invoice_head', 'cabang_id' => $this->jakarta]);
    }

    public function test_power_admin_can_only_read_and_manage_master_and_users_in_own_branch(): void
    {
        $palembangAdmin = $this->account('Power Admin', $this->palembang);
        $jakartaAdmin = $this->account('Power Admin', $this->jakarta);
        $payload = ['kode' => 'SUP-SAMA', 'nama' => 'Supplier Jakarta', 'status' => 'inactive', 'cabang_id' => $this->palembang];
        $this->actingAs($jakartaAdmin)->post(route('suppliers.store'), $payload)->assertSessionHasNoErrors();
        $jakartaSupplier = DB::table('supplier')->where('nama', 'Supplier Jakarta')->value('id');
        $this->assertDatabaseHas('supplier', ['id' => $jakartaSupplier, 'cabang_id' => $this->jakarta]);
        $this->actingAs($palembangAdmin)->post(route('suppliers.store'), array_replace($payload, ['nama' => 'Supplier Palembang']))
            ->assertSessionHasNoErrors();
        $this->get(route('suppliers.index'))->assertOk()->assertSee('Supplier Palembang')->assertDontSee('Supplier Jakarta');
        $this->get(route('suppliers.edit', $jakartaSupplier))->assertNotFound();
        $this->get(route('human-capital.users.edit', $jakartaAdmin))->assertNotFound();
        $this->actingAs($this->account('Power Admin', null))->get(route('suppliers.index'))->assertForbidden();
    }

    public function test_order_and_activity_are_attributed_to_authenticated_branch_and_user(): void
    {
        $actor = $this->account('Finance', $this->palembang);
        $other = $this->account('Finance', $this->jakarta);
        $supplier = DB::table('supplier')->where('kode', 'SUP-LEGACY')->value('id');
        $item = DB::table('barang')->insertGetId([
            'sku' => 'PAL-001', 'nama' => 'Barang Palembang', 'cabang_id' => $this->palembang, 'supplier_id' => $supplier,
        ]);
        $otherItem = DB::table('barang')->insertGetId(['sku' => 'JKT-001', 'nama' => 'Barang Jakarta', 'cabang_id' => $this->jakarta]);
        $payload = [
            'supplier_id' => $supplier,
            'status' => 'draft',
            'details' => [['barang_id' => $otherItem, 'qty' => 2, 'dpp' => 1000]],
            'cabang_id' => $this->jakarta,
            'created_by' => $other->id,
        ];

        $this->actingAs($actor)->post(route('purchase-orders.store'), $payload)->assertSessionHasErrors('details.0.barang_id');
        $payload['details'][0]['barang_id'] = $item;
        $this->post(route('purchase-orders.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('purchase-orders.index'));
        $order = DB::table('purchase_order_head')->where('created_by', $actor->id)->first();
        $this->assertNotNull($order);
        $this->assertSame($this->palembang, $order->cabang_id);
        $entry = DB::table('transaksi_cabang')->where('jenis', 'purchase_order_head')->where('dokumen_id', $order->id)->first();
        $this->assertSame($actor->id, $entry->created_by);
        $this->assertSame($this->palembang, $entry->cabang_id);
        $this->get(route('branch-transactions.index'))->assertOk()->assertSee($order->doc_no)->assertSee($actor->name)->assertDontSee('PO-LAMA');
        $this->get(route('branch-transactions.show', $entry->id))->assertOk()->assertSee($order->doc_no)->assertSee($actor->name);
        $this->get(route('dashboard'))->assertOk()->assertSee($order->doc_no);

        $this->actingAs($other)->get(route('purchase-orders.edit', $order->id))->assertNotFound();
        $this->post(route('purchase-orders.bulk-status'), ['ids' => [$order->id], 'status' => 'approved'] + $this->statusCredentials())->assertSessionHasErrors('ids.0');
        $this->get(route('branch-transactions.show', $entry->id))->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertDontSee($order->doc_no);
        $this->actingAs($this->account('Warehouse', $this->palembang))->get(route('branch-transactions.show', $entry->id))->assertNotFound();
    }

    public function test_transaction_tables_link_to_branch_scoped_print_previews(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'CETAK-01', 'nama' => 'Customer Cetak']);
        $supplier = DB::table('supplier')->where('kode', 'SUP-LEGACY')->value('id');
        $unit = DB::table('satuan')->insertGetId($branch + ['kode' => 'PCS', 'nama' => 'Pcs']);
        $item = DB::table('barang')->insertGetId($branch + [
            'Kdbrg' => 'BRG-01', 'sku' => 'CETAK-01', 'barcode' => '123456789', 'nama' => 'Barang Cetak', 'satuan_id' => $unit,
        ]);
        $purchaseOrder = DB::table('purchase_order_head')->insertGetId($branch + [
            'supplier_id' => $supplier, 'doc_no' => 'CETAK-PO', 'payment_term' => '30', 'due_date' => '2026-12-21',
        ]);
        $purchaseInvoice = DB::table('pembelian_invoice_head')->insertGetId($branch + [
            'supplier_id' => $supplier, 'doc_no' => 'CETAK-PI', 'purchase_order_head_id' => $purchaseOrder,
        ]);
        $transactions = [
            ['sales-orders', 'Sales Order', 'sales_order', 'Customer Cetak', ['customer_id' => $customer, 'doc_no' => 'CETAK-SO']],
            ['sales-invoices', 'Sales Invoice', 'sales_invoice', 'Customer Cetak', ['customer_id' => $customer, 'doc_no' => 'CETAK-SI', 'payment_status' => 'paid']],
            ['penjualans', 'Nota Penjualan', 'penjualan', 'Customer Cetak', ['customer_id' => $customer, 'doc_no' => 'CETAK-JUAL']],
            ['purchase-orders', 'Purchase Order', 'purchase_order', 'Supplier Lama', $purchaseOrder],
            ['purchase-invoices', 'Invoice Pembelian', 'pembelian_invoice', 'Supplier Lama', $purchaseInvoice],
            ['pembelians', 'Nota Pembelian', 'pembelian', 'Supplier Lama', [
                'supplier_id' => $supplier, 'doc_no' => 'CETAK-BELI', 'purchase_invoice_head_id' => $purchaseInvoice,
            ]],
        ];

        $finance = $this->account('Finance', $this->palembang);
        $otherFinance = $this->account('Finance', $this->jakarta);
        $employee = $this->employee($this->palembang, 'Pegawai Pencetak');
        DB::table('pegawai')->where('id', $employee)->update(['user_id' => $finance->id, 'nip' => '0021030']);

        foreach ($transactions as [$type, $title, $table, $party, $header]) {
            $id = is_array($header) ? DB::table($table.'_head')->insertGetId($branch + $header) : $header;
            DB::table($table.'_detail')->insert([
                $table.'_head_id' => $id,
                'barang_id' => $item, 'qty' => 2, 'dpp' => 10000, 'disc' => 10, 'ppn' => 11, 'total' => 9990,
            ]);

            $url = route('transactions.print', [$type, $id]);
            $this->actingAs($finance)->get(route($type.'.index'))->assertOk()->assertSee($url);
            $preview = $this->get($url)->assertOk()
                ->assertSee($title)
                ->assertSee('Cabang Palembang (0021)')
                ->assertSee($party)
                ->assertSeeText('DistoQa')
                ->assertSeeText('NIP Pencetak')
                ->assertSee('<p class="watermark-identity">0021030</p>', false)
                ->assertDontSeeText($finance->name)
                ->assertSeeText('Kode Barang / Nama Barang')
                ->assertSeeText('BRG-01 - Barang Cetak')
                ->assertDontSeeText('123456789')
                ->assertSeeText('2 Pcs')
                ->assertSeeText('5.000,00')
                ->assertSeeText('10%')
                ->assertSeeText('9.000,00')
                ->assertSeeText('990,00')
                ->assertSeeText('9.990,00');

            if ($type === 'purchase-orders') {
                $preview->assertSeeText('30 Hari')->assertSeeText('21/12/2026');
            }
            if ($type === 'sales-invoices') {
                $preview->assertSeeText('Pembayaran')->assertSeeText('Paid');
            }

            $this->actingAs($otherFinance)->get($url)->assertNotFound();
        }

        $url = route('transactions.print', ['purchase-orders', $purchaseOrder]);
        foreach (['Admin', 'Power Admin'] as $role) {
            $admin = $this->account($role, $this->palembang);
            $employee = $this->employee($this->palembang, 'Pegawai '.$role);
            DB::table('pegawai')->where('id', $employee)->update(['user_id' => $admin->id]);

            $this->actingAs($admin)->get($url)->assertOk()
                ->assertSeeText('Dicetak oleh')
                ->assertSee('<p class="watermark-identity">'.e($admin->name).'</p>', false)
                ->assertDontSeeText('NIP Pencetak');
        }

        $this->actingAs($this->account('Warehouse', $this->palembang))->get($url)->assertForbidden();
        $this->actingAs($finance)->get(route('transactions.print', ['unsupported', $purchaseOrder]))->assertNotFound();
    }

    public function test_delivery_and_warehouse_load_print_previews_respect_operational_access(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'OPS-CUS', 'nama' => 'Customer Pengiriman']);
        $unit = DB::table('satuan')->insertGetId($branch + ['kode' => 'PCS', 'nama' => 'Pcs']);
        $item = DB::table('barang')->insertGetId($branch + [
            'Kdbrg' => 'OPS-01', 'barcode' => '987654321', 'sku' => 'OPS-SKU', 'nama' => 'Barang Operasional', 'satuan_id' => $unit,
        ]);
        $order = DB::table('sales_order_head')->insertGetId($branch + ['customer_id' => $customer, 'doc_no' => 'SO-CETAK-OPS']);
        $delivery = DB::table('delivery_head')->insertGetId($branch + [
            'sales_order_head_id' => $order, 'doc_no' => 'DO-CETAK-OPS', 'status' => 'post',
        ]);
        $warehouse = DB::table('gudang')->where('kode', 'GDG-LEGACY')->value('id');
        $vehicle = DB::table('mobil')->insertGetId($branch + ['plat_nomor' => 'BG 9876 ZZ']);
        $load = DB::table('load_barang_head')->insertGetId($branch + [
            'sales_order_head_id' => $order, 'delivery_head_id' => $delivery, 'gudang_id' => $warehouse,
            'mobil_id' => $vehicle, 'doc_no' => 'LOAD-CETAK-OPS', 'status' => 'post',
        ]);
        DB::table('delivery_detail')->insert(['delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => 3]);
        DB::table('load_barang_detail')->insert(['load_barang_head_id' => $load, 'barang_id' => $item, 'qty' => 2]);

        $warehouseUser = $this->account('Warehouse', $this->palembang);
        $operationsUser = $this->account('Operations', $this->palembang);
        $otherBranch = $this->account('Warehouse', $this->jakarta);
        $finance = $this->account('Finance', $this->palembang);
        $employee = $this->employee($this->palembang, 'Petugas Pencetak');
        DB::table('pegawai')->where('id', $employee)->update(['user_id' => $warehouseUser->id, 'nip' => '0021070']);

        foreach ([
            ['deliveries', $delivery, 'Delivery Order', '3 Pcs', ['SO-CETAK-OPS', 'Penerima']],
            ['warehouse-loads', $load, 'Load Barang Gudang', '2 Pcs', ['DO-CETAK-OPS', 'Gudang Lama', 'BG 9876 ZZ', 'Pengemudi']],
        ] as [$type, $id, $title, $quantity, $references]) {
            $url = route('operations.transactions.print', [$type, $id]);
            $this->actingAs($warehouseUser)->get(route($type.'.index'))->assertOk()->assertSee($url);
            $this->get($url)->assertOk()
                ->assertSeeText([$title, 'Cabang Palembang (0021)', 'Customer Pengiriman', 'OPS-01 - Barang Operasional', $quantity, ...$references])
                ->assertSee('<p class="watermark-identity">0021070</p>', false)
                ->assertDontSeeText(['987654321', 'Harga Satuan', 'Diskon', 'PPN']);
            $this->actingAs($operationsUser)->get($url)->assertOk();
            $this->actingAs($otherBranch)->get($url)->assertNotFound();
            $this->actingAs($finance)->get($url)->assertForbidden();
            $this->get(route('transactions.print', [$type, $id]))->assertNotFound();
        }

        $this->actingAs($warehouseUser)->get(route('operations.transactions.print', ['sales-orders', $order]))->assertNotFound();
    }

    public function test_approved_and_posted_transactions_cannot_be_edited_or_reopened_in_bulk(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'LOCK-CUS', 'nama' => 'Customer Uji']);
        $supplier = DB::table('supplier')->where('kode', 'SUP-LEGACY')->value('id');
        $warehouse = DB::table('gudang')->where('kode', 'GDG-LEGACY')->value('id');
        $order = DB::table('sales_order_head')->insertGetId($branch + [
            'customer_id' => $customer, 'doc_no' => 'LOCK-SO-REF', 'status' => 'approved',
        ]);
        $finance = $this->account('Finance', $this->palembang);
        $operator = $this->account('Warehouse', $this->palembang);
        $powerAdmin = $this->account('Power Admin', $this->palembang);
        $modules = [
            ['sales-orders', 'sales_order_head', 'status', ['customer_id' => $customer]],
            ['sales-invoices', 'sales_invoice_head', 'payment_status', ['customer_id' => $customer]],
            ['penjualans', 'penjualan_head', 'status', ['customer_id' => $customer]],
            ['purchase-orders', 'purchase_order_head', 'status', ['supplier_id' => $supplier]],
            ['purchase-invoices', 'pembelian_invoice_head', 'status', ['supplier_id' => $supplier]],
            ['deliveries', 'delivery_head', 'status', ['sales_order_head_id' => $order]],
            ['warehouse-loads', 'load_barang_head', 'status', ['sales_order_head_id' => $order, 'gudang_id' => $warehouse]],
        ];

        foreach ($modules as [$route, $table, $column, $fields]) {
            $staff = in_array($route, ['deliveries', 'warehouse-loads'], true) ? $operator : $finance;
            $draft = DB::table($table)->insertGetId($branch + $fields + [
                $column => 'draft', 'doc_no' => "LOCK-$route-draft",
            ]);

            foreach (['approved', 'post'] as $status) {
                $locked = DB::table($table)->insertGetId($branch + $fields + [
                    $column => $status, 'doc_no' => "LOCK-$route-$status",
                ]);
                $lockedEditUrl = route($route.'.edit', $locked);
                $this->actingAs($powerAdmin)->get(route($route.'.index'))->assertOk()
                    ->assertSee(route($route.'.edit', $draft))
                    ->assertDontSee($lockedEditUrl)
                    ->assertSee('type="button" disabled', false);

                foreach ([$staff, $powerAdmin] as $actor) {
                    $this->actingAs($actor)->get($lockedEditUrl)->assertForbidden();
                    $this->put(route($route.'.update', $locked), [$column => 'draft'])->assertForbidden();
                }

                if ($route !== 'penjualans') {
                    $this->post(route($route.'.bulk-status'), [
                        'ids' => [$draft, $locked], $column => 'draft',
                    ])->assertForbidden();
                }

                $this->assertDatabaseHas($table, ['id' => $locked, $column => $status]);
                $this->assertDatabaseHas($table, ['id' => $draft, $column => 'draft']);
            }

            if ($route === 'purchase-orders') {
                $this->post(route($route.'.bulk-status'), ['ids' => [$draft], 'status' => 'approved'] + $this->statusCredentials())
                    ->assertRedirect(route($route.'.index'))->assertSessionHasNoErrors();
                $this->assertDatabaseHas($table, ['id' => $draft, 'status' => 'approved']);
            }
        }
    }

    public function test_delivery_inherits_branch_and_shared_warehouse_stock_stays_scoped(): void
    {
        $operator = $this->account('Warehouse', $this->palembang);
        $warehouse = DB::table('gudang')->where('kode', 'GDG-LEGACY')->value('id');
        DB::table('gudang_cabang')->insert(['gudang_id' => $warehouse, 'cabang_id' => $this->jakarta]);
        $orderIds = [];
        $itemIds = [];
        foreach ([$this->palembang => 'Palembang', $this->jakarta => 'Jakarta'] as $branch => $name) {
            $customer = DB::table('customer')->insertGetId(['kode' => 'CUS-1', 'nama' => $name, 'cabang_id' => $branch]);
            $item = DB::table('barang')->insertGetId(['sku' => 'SKU-1', 'nama' => 'Produk '.$name, 'cabang_id' => $branch]);
            $order = DB::table('sales_order_head')->insertGetId([
                'customer_id' => $customer, 'doc_no' => 'SO-'.$name, 'status' => 'approved', 'cabang_id' => $branch,
            ]);
            DB::table('sales_order_detail')->insert(['sales_order_head_id' => $order, 'barang_id' => $item, 'qty' => 2]);
            DB::table('stok_barang')->insert(['barang_id' => $item, 'gudang_id' => $warehouse, 'cabang_id' => $branch, 'qty_available' => 2]);
            $orderIds[$branch] = $order;
            $itemIds[$branch] = $item;
        }

        $this->actingAs($operator)->get(route('deliveries.create'))->assertOk()->assertSee('SO-Palembang')->assertDontSee('SO-Jakarta');
        $payload = [
            'sales_order_head_id' => $orderIds[$this->jakarta], 'status' => 'draft',
            'details' => [['barang_id' => $itemIds[$this->palembang], 'qty' => 2]],
        ];
        $this->post(route('deliveries.store'), $payload)->assertSessionHasErrors('sales_order_head_id');
        $payload['sales_order_head_id'] = $orderIds[$this->palembang];
        $this->post(route('deliveries.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('deliveries.index'));
        $order = $orderIds[$this->palembang];
        $this->assertDatabaseHas('delivery_head', ['sales_order_head_id' => $order, 'cabang_id' => $this->palembang, 'created_by' => $operator->id]);
        $delivery = DB::table('delivery_head')->where('sales_order_head_id', $order)->value('id');
        $this->get(route('deliveries.create'))->assertOk()->assertDontSee('SO-Palembang');
        $this->post(route('deliveries.store'), $payload)->assertSessionHasErrors('sales_order_head_id');
        $this->assertSame(1, DB::table('delivery_head')->where('sales_order_head_id', $order)->count());
        $this->get(route('deliveries.edit', $delivery))->assertOk()->assertSee('SO-Palembang');
        $this->put(route('deliveries.update', $delivery), $payload)->assertSessionHasNoErrors();
        $this->post(route('deliveries.bulk-status'), ['ids' => [$delivery], 'status' => 'delivered'] + $this->statusCredentials())
            ->assertRedirect(route('deliveries.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'post']);

        $load = DB::table('load_barang_head')->insertGetId([
            'sales_order_head_id' => $order, 'delivery_head_id' => $delivery, 'gudang_id' => $warehouse,
            'cabang_id' => $this->palembang, 'doc_no' => 'LOAD-POSTING-UJI', 'status' => 'draft',
        ]);
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load], 'status' => 'loaded'] + $this->statusCredentials())
            ->assertRedirect(route('warehouse-loads.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('delivery_head', ['id' => $delivery, 'status' => 'post']);
        $this->get(route('deliveries.edit', $delivery))->assertForbidden();

        $this->get(route('stocks.index'))->assertOk()->assertSee('Produk Palembang')->assertDontSee('Produk Jakarta');
        $otherStock = DB::table('stok_barang')->where('cabang_id', $this->jakarta)->value('id');
        $this->get(route('stocks.edit', $otherStock))->assertNotFound();
    }

    public function test_two_deliveries_share_a_load_without_mixing_customers_or_quantities(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $operator = $this->account('Operations', $this->palembang);
        $salesman = $this->account('Salesman', $this->palembang);
        $warehouse = DB::table('gudang')->insertGetId($branch + ['kode' => 'GDG-LD02', 'nama' => 'Gudang Muat']);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'MULTI', 'nama' => 'Produk Bersama']);
        $this->addSalesStock($item, 20);
        $customers = $deliveries = $orders = $lines = [];
        foreach ([2, 5] as $qty) {
            $customers[] = $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'C'.$qty, 'nama' => 'Toko '.$qty]);
            $rep = DB::table('salesman')->insertGetId($branch + ['kode' => 'REP-'.$qty, 'nama' => 'Salesman '.$qty,
                'user_id' => $qty === 5 ? $salesman->id : null]);
            $orders[] = $order = DB::table('sales_order_head')->insertGetId($branch + [
                'salesman_id' => $rep, 'customer_id' => $customer, 'status' => 'post', 'doc_no' => 'SO-'.$qty, 'created_by' => $qty === 5 ? $salesman->id : $operator->id,
            ]);
            DB::table('sales_order_detail')->insert(['sales_order_head_id' => $order, 'barang_id' => $item, 'qty' => $qty, 'unit_price' => 100, 'dpp' => 100 * $qty]);
            $deliveries[] = $delivery = DB::table('delivery_head')->insertGetId($branch + [
                'sales_order_head_id' => $order, 'doc_no' => 'DO-'.$qty, 'status' => 'delivered',
            ]);
            DB::table('delivery_detail')->insert(['delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => $qty]);
            $lines[] = ['delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => $qty];
        }
        $payload = ['delivery_ids' => $deliveries, 'details' => $lines, 'gudang_id' => $warehouse,
            'tanggal_keberangkatan' => '2026-11-24', 'status' => 'draft'];
        $this->actingAs($operator)->get(route('warehouse-loads.create'))->assertOk()->assertSee('multiple required', false)
            ->assertSeeText('Toko 2')->assertSeeText('Toko 5')->assertSee('<summary', false);
        $this->post(route('warehouse-loads.store'), array_replace($payload, ['details' => [$lines[0]]]))->assertSessionHasErrors('details');
        $this->post(route('warehouse-loads.store'), $payload)->assertSessionHasNoErrors();
        $load = DB::table('load_barang_head')->where('delivery_head_id', $deliveries[0])->first();
        $this->get(route('operations.transactions.print', ['warehouse-loads', $load->id]))->assertOk()
            ->assertSeeTextInOrder(['No. Kendaraan', 'Gudang Muat', 'Kode Barang / Nama Barang',
                'DO-2 — Toko 2 — Salesman 2', 'Produk Bersama', 'DO-5 — Toko 5 — Salesman 5', 'Produk Bersama'])
            ->assertDontSee('<dt>Delivery Order</dt>', false);
        foreach ($lines as $line) {
            $this->assertDatabaseHas('load_barang_detail', $line + ['load_barang_head_id' => $load->id]);
        }
        $this->post(route('warehouse-loads.store'), $payload)->assertSessionHasErrors('delivery_ids');
        $this->get(route('warehouse-loads.edit', $load->id))->assertOk()->assertSeeText('DO-2')->assertSeeText('DO-5');
        $edit = $payload + ['doc_no' => $load->doc_no];
        $edit['details'][1]['qty'] = 6;
        $this->put(route('warehouse-loads.update', $load->id), $edit)->assertSessionHasErrors('details');
        $this->assertDatabaseHas('load_barang_detail', $lines[1] + ['load_barang_head_id' => $load->id]);
        $this->put(route('warehouse-loads.update', $load->id), $payload + ['doc_no' => $load->doc_no])->assertSessionHasNoErrors();
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load->id], 'status' => 'loaded'] + $this->statusCredentials())->assertSessionHasNoErrors();
        foreach ($deliveries as $delivery) {
            $this->assertDatabaseHas('delivery_head', ['id' => $delivery, 'status' => 'post']);
        }
        $this->assertEquals(5, \App\Support\StockMutationSync::loadedQuantitiesBySalesOrder($orders[1])[$item]);
        $this->actingAs($salesman)->get(route('mobile.listing', 'loads'))->assertOk()->assertSeeText('Toko 5')->assertDontSeeText('Toko 2');
        $finance = $this->account('Finance', $this->palembang);
        $invoice = ['customer_id' => $customers[0], 'load_barang_head_id' => $load->id, 'payment_status' => 'draft',
            'details' => [['barang_id' => $item, 'qty' => 5, 'dpp' => 500]]];
        $this->actingAs($finance)->get(route('sales-invoices.create'))->assertOk()->assertSeeText('DO-5');
        $this->post(route('sales-invoices.store'), $invoice)->assertSessionHasErrors('details');
        $invoice['customer_id'] = $customers[1];
        $this->post(route('sales-invoices.store'), $invoice)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_invoice_head', ['customer_id' => $customers[1], 'load_barang_head_id' => $load->id]);
        $invoiceId = DB::table('sales_invoice_head')->where('load_barang_head_id', $load->id)->value('id');
        $this->post(route('sales-invoices.bulk-status'), ['ids' => [$invoiceId], 'payment_status' => 'paid'] + $this->statusCredentials())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('load_barang_head', ['id' => $load->id, 'status' => 'loaded']);
        $this->assertDatabaseHas('penjualan_head', ['customer_id' => $customers[1], 'sales_order_head_id' => $orders[1]]);
    }

    public function test_mobile_salesman_can_create_customers_and_only_manage_own_orders(): void
    {
        $salesman = $this->account('Salesman', $this->palembang);
        $otherSalesman = $this->account('Salesman', $this->palembang);
        $branch = ['cabang_id' => $this->palembang];
        $salesmanId = DB::table('salesman')->insertGetId($branch + ['user_id' => $salesman->id, 'kode' => 'SM-1', 'nama' => 'Salesman Mobile']);
        $otherSalesmanId = DB::table('salesman')->insertGetId($branch + ['user_id' => $otherSalesman->id, 'kode' => 'SM-2', 'nama' => 'Salesman Lain']);
        $group = DB::table('group_customer')->insertGetId($branch + ['kode' => 'MOB', 'nama' => 'Grup Mobile']);
        $pcs = DB::table('satuan')->insertGetId($branch + ['kode' => 'PCS-MOB', 'nama' => 'Pcs']);
        $box = DB::table('satuan')->insertGetId($branch + ['kode' => 'BOX-MOB', 'nama' => 'Box']);
        $item = DB::table('barang')->insertGetId($branch + [
            'sku' => 'MOB-A', 'nama' => 'Barang Mobile', 'isi1' => 1, 'satuan_id' => $pcs,
            'isi2' => 6, 'satuan2' => $box, 'ppn' => 12,
        ]);
        $this->addSalesStock($item, 20);
        DB::table('harga_jual')->insert($branch + ['barang_id' => $item, 'gorup_customer_id' => $group, 'harga' => 7500]);

        $this->actingAs($salesman)->get(route('dashboard'))->assertRedirect(route('mobile.dashboard'));
        $this->get(route('mobile.dashboard'))->assertOk()->assertSeeText('Dashboard Salesman');
        $this->get(route('mobile.listing', 'cars'))->assertForbidden();
        $this->get(route('sales-orders.create'))->assertForbidden();
        $this->get(route('mobile.customers.create'))->assertOk()->assertSee(route('mobile.customers.store'));
        $this->post(route('mobile.customers.store'), [
            'kode' => 'MOB-CUS', 'nama' => 'Customer Mobile', 'group_customer_id' => $group,
            'salesman_id' => $otherSalesmanId, 'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect(route('mobile.listing', 'customers'));
        $customer = DB::table('customer')->where('kode', 'MOB-CUS')->first();
        $this->assertDatabaseHas('customer', $branch + ['id' => $customer->id, 'status' => 'inactive', 'salesman_id' => $salesmanId]);
        $this->put(route('customers.update', $customer->id))->assertForbidden();
        $this->get(route('mobile.sales-orders.create'))->assertOk()
            ->assertSee('mobile-order-summary')->assertSee('mobile-order-details')
            ->assertSee('data-field="unit_level"', false)->assertSee('data-field="quantity"', false)
            ->assertSee('data-field="disc"', false)->assertDontSee('data-field="ppn"', false)
            ->assertSeeText(['No. Dokumen', 'Draft'])->assertDontSeeText('Tambah Sales Order');

        $payload = [
            'customer_id' => $customer->id, 'salesman_id' => $otherSalesmanId, 'status' => 'post',
            'details' => [['barang_id' => $item, 'unit_level' => 2, 'quantity' => 2, 'dpp' => 1, 'disc' => 5, 'ppn' => 0]],
        ];
        $unlinked = $this->account('Salesman', $this->palembang);
        $this->actingAs($unlinked)->post(route('mobile.sales-orders.store'), $payload)->assertSessionHasErrors('salesman_id');
        $this->assertDatabaseMissing('sales_order_head', ['created_by' => $unlinked->id]);
        $this->actingAs($salesman);
        $this->post(route('mobile.sales-orders.store'), array_replace($payload, [
            'details' => [array_replace($payload['details'][0], ['unit_level' => 3])],
        ]))->assertSessionHasErrors('details.0.unit_level');
        $this->post(route('mobile.sales-orders.store'), array_replace($payload, [
            'details' => [array_replace($payload['details'][0], ['disc' => 101])],
        ]))->assertSessionHasErrors('details.0.disc');
        $this->post(route('mobile.sales-orders.store'), array_replace($payload, [
            'details' => [$payload['details'][0], ['barang_id' => $item, 'unit_level' => 1, 'quantity' => 9]],
        ]))->assertSessionHasErrors('details.0.quantity');
        $this->post(route('mobile.sales-orders.store'), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('mobile.listing', 'orders'));
        $order = DB::table('sales_order_head')->where('created_by', $salesman->id)->first();
        $this->assertDatabaseHas('sales_order_head', $branch + ['id' => $order->id, 'salesman_id' => $salesmanId, 'status' => 'draft']);
        $this->assertDatabaseHas('sales_order_detail', ['sales_order_head_id' => $order->id, 'qty' => 12, 'dpp' => 90000, 'disc' => 5, 'ppn' => 12, 'total' => 95760]);
        $detail = DB::table('sales_order_detail')->where('sales_order_head_id', $order->id);
        $payload['details'][0]['detail_id'] = $detail->value('id');
        DB::table('harga_jual')->where('barang_id', $item)->update(['harga' => 8000]);
        $detail->update(['ppn' => 0]);
        $this->get(route('mobile.sales-orders.edit', $order->id))->assertOk()
            ->assertSee('mobile-order-summary')->assertSeeText(['No. Dokumen', $order->doc_no, 'Draft'])
            ->assertSee('data-selected-level="2"', false)->assertSee('value="2" min="0" step="any"', false)
            ->assertDontSeeText('Edit Sales Order');
        $payload['details'][0]['quantity'] = 3;
        $payload['details'][0]['disc'] = 10;
        $this->put(route('mobile.sales-orders.update', $order->id), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('mobile.listing', 'orders'));
        $this->assertDatabaseHas('sales_order_head', ['id' => $order->id, 'status' => 'draft']);
        $this->assertDatabaseHas('sales_order_detail', ['sales_order_head_id' => $order->id, 'qty' => 18, 'dpp' => 135000, 'disc' => 10, 'ppn' => 0, 'total' => 121500]);

        $this->actingAs($otherSalesman)->get(route('mobile.listing', 'orders'))->assertOk()->assertDontSeeText($order->doc_no);
        $this->get(route('mobile.sales-orders.edit', $order->id))->assertNotFound();
        $this->put(route('mobile.sales-orders.update', $order->id), $payload)->assertNotFound();
        $this->delete(route('mobile.sales-orders.destroy', $order->id))->assertNotFound();

        $status = DB::table('sales_order_head')->where('id', $order->id);
        $status->update(['status' => 'approved']);
        $this->actingAs($salesman)->delete(route('mobile.sales-orders.destroy', $order->id))->assertForbidden();
        $status->update(['status' => 'draft']);
        $this->delete(route('mobile.sales-orders.destroy', $order->id))->assertRedirect(route('mobile.listing', 'orders'));
        $this->assertSoftDeleted('sales_order_head', ['id' => $order->id]);
    }

    public function test_mobile_driver_only_sees_assigned_vehicles_and_loads(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $driver = $this->account('Driver', $this->palembang);
        $replacement = $this->account('Driver', $this->palembang);
        $otherBranch = $this->account('Driver', $this->jakarta);
        $ops = $this->account('Operations', $this->palembang);
        $vehicle = ['plat_nomor' => 'BG 1234 MO', 'status' => 'active'];
        $this->actingAs($ops)->post(route('cars.store'), $vehicle + ['driver_user_id' => $otherBranch->id])
            ->assertSessionHasErrors('driver_user_id');
        $this->post(route('cars.store'), $vehicle + ['driver_user_id' => $driver->id])
            ->assertSessionHasNoErrors()->assertRedirect(route('cars.index'));
        $car = DB::table('mobil')->where('plat_nomor', $vehicle['plat_nomor'])->value('id');
        $secondCar = DB::table('mobil')->insertGetId($branch + ['plat_nomor' => 'BG 5555 XX', 'driver_user_id' => $replacement->id]);

        $warehouse = DB::table('gudang')->insertGetId($branch + ['kode' => 'GDG-LD01', 'nama' => 'Gudang Loading Mobile']);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'DRV-CUS', 'nama' => 'Customer Pengiriman']);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'DRV-BRG', 'nama' => 'Barang Pengiriman']);
        $salesman = DB::table('salesman')->insertGetId($branch + ['kode' => 'SL-01', 'nama' => 'Salesman Muatan']);
        $order = DB::table('sales_order_head')->insertGetId($branch + ['customer_id' => $customer, 'salesman_id' => $salesman, 'doc_no' => 'DRV-SO', 'status' => 'post']);
        $delivery = DB::table('delivery_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'doc_no' => 'DRV-DO', 'status' => 'delivered']);
        DB::table('delivery_detail')->insert(['delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => 3]);
        $this->get(route('warehouse-loads.create'))->assertOk()->assertSee('Salesman Muatan')->assertSee($driver->name)
            ->assertSee('name="tanggal_keberangkatan"', false);
        $this->post(route('warehouse-loads.store'), [
            'tanggal_keberangkatan' => '2026-11-23',
            'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'mobil_id' => $car,
            'doc_no' => 'LOAD-UJI', 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 3]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('warehouse-loads.index'));
        $load = DB::table('load_barang_head')->where('mobil_id', $car)->first();
        $this->assertEquals($driver->id, $load->driver_user_id);
        $this->assertSame('2026-11-23', $load->tanggal_keberangkatan);

        $this->actingAs($driver)->get(route('dashboard'))->assertRedirect(route('mobile.dashboard'));
        $this->get(route('mobile.dashboard'))->assertOk()->assertSeeText('Dashboard Driver');
        $this->get(route('mobile.listing', 'cars'))->assertOk()->assertSee('BG 1234 MO')->assertDontSee('BG 5555 XX');
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertSeeText([$load->doc_no, 'Barang Pengiriman', 'Gudang Loading Mobile']);
        $this->get(route('mobile.profile'))->assertOk()->assertSeeText($driver->name);
        $this->actingAs($driver, 'web')->put(route('user-profile-information.update'), [
            'name' => 'Nama Baru', 'username' => $driver->username, 'email' => $driver->email,
        ])->assertForbidden();
        $this->get(route('mobile.listing', 'orders'))->assertForbidden();
        $this->post(route('mobile.sales-orders.store'))->assertForbidden();
        $this->post(route('mobile.customers.store'))->assertForbidden();
        $this->get(route('mobile.listing', 'customers'))->assertOk()->assertSeeText('Customer Pengiriman')->assertDontSeeText('Tambah Customer');
        foreach (['items', 'good-stock', 'bad-stock', 'return-stock'] as $section) {
            $this->get(route('mobile.listing', $section))->assertOk();
        }

        $this->actingAs($ops)->put(route('cars.update', $car), $vehicle + ['driver_user_id' => $replacement->id])
            ->assertSessionHasNoErrors()->assertRedirect(route('cars.index'));
        $this->actingAs($replacement)->get(route('mobile.listing', 'cars'))->assertOk()->assertSee('BG 1234 MO');
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);
        $this->actingAs($driver)->get(route('mobile.listing', 'loads'))->assertOk()->assertSee($load->doc_no);
        $this->actingAs($otherBranch)->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);

        $this->actingAs($ops)->get(route('warehouse-loads.edit', $load->id))->assertOk()
            ->assertSeeText('Salesman Muatan')->assertSee('2026-11-23')->assertSee('data-driver="'.e($driver->name).'"', false);
        $this->put(route('warehouse-loads.update', $load->id), [
            'tanggal_keberangkatan' => '2026-11-24',
            'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'mobil_id' => $secondCar,
            'doc_no' => $load->doc_no, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 3]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('warehouse-loads.index'));
        $this->assertDatabaseHas('load_barang_head', ['id' => $load->id, 'tanggal_keberangkatan' => '2026-11-24', 'mobil_id' => $secondCar, 'driver_user_id' => $replacement->id]);
        $this->actingAs($replacement)->get(route('mobile.listing', 'loads'))->assertOk()->assertSee($load->doc_no);
        $this->actingAs($driver)->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);
    }

    public function test_invoice_and_final_note_keep_two_so_prices_for_one_sku_and_customer(): void
    {
        $this->actingAs($this->account('Finance', $this->palembang));
        $branch = ['cabang_id' => $this->palembang];
        $group = DB::table('group_customer')->insertGetId($branch + ['kode' => 'MT', 'nama' => 'MT']);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'C', 'nama' => 'Toko', 'group_customer_id' => $group]);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'X', 'nama' => 'Produk']);
        $warehouse = DB::table('gudang')->insertGetId($branch + ['kode' => 'TEST', 'nama' => 'Gudang']);
        DB::table('harga_jual')->insert($branch + ['barang_id' => $item, 'gorup_customer_id' => $group, 'harga' => 150000]);
        $lines = [];
        foreach ([5 => 100000, 3 => 110000] as $qty => $price) {
            $order = DB::table('sales_order_head')->insertGetId($branch + ['customer_id' => $customer, 'doc_no' => 'SO-'.$qty, 'status' => 'post']);
            $source = DB::table('sales_order_detail')->insertGetId(['sales_order_head_id' => $order, 'barang_id' => $item,
                'qty' => $qty, 'dpp' => $qty * $price, 'unit_price' => $price, 'disc' => 2, 'ppn' => 11]);
            $delivery = DB::table('delivery_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'doc_no' => 'DO-'.$qty]);
            $load ??= DB::table('load_barang_head')->insertGetId($branch + ['sales_order_head_id' => $order,
                'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'doc_no' => 'LD', 'status' => 'loaded']);
            DB::table('load_barang_do')->insert(['load_barang_head_id' => $load, 'delivery_head_id' => $delivery]);
            DB::table('load_barang_detail')->insert(['load_barang_head_id' => $load, 'delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => $qty]);
            $lines[] = ['sales_order_detail_id' => $source, 'barang_id' => $item, 'qty' => $qty, 'dpp' => 1, 'disc' => 99, 'ppn' => 0];
        }
        $payload = ['customer_id' => $customer, 'load_barang_head_id' => $load, 'payment_status' => 'draft', 'details' => $lines];
        $ambiguous = $payload;
        unset($ambiguous['details'][0]['sales_order_detail_id']);
        $this->post(route('sales-invoices.store'), $ambiguous)->assertSessionHasErrors('details');
        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasNoErrors();
        $invoice = DB::table('sales_invoice_head')->where('load_barang_head_id', $load)->value('id');
        $this->get(route('sales-invoices.edit', $invoice))->assertOk();
        $this->post(route('sales-invoices.bulk-status'), ['ids' => [$invoice], 'payment_status' => 'paid'] + $this->statusCredentials())->assertSessionHasNoErrors();
        foreach (['sales_invoice_detail', 'penjualan_detail'] as $table) {
            foreach ($lines as $i => $line) {
                $price = $i ? 110000 : 100000;
                $this->assertDatabaseHas($table, ['sales_order_detail_id' => $line['sales_order_detail_id'], 'qty' => $line['qty'],
                    'unit_price' => $price, 'dpp' => $price * $line['qty'], 'disc' => 2, 'ppn' => 11]);
            }
            $this->assertEquals(830000, DB::table($table)->sum('dpp'));
        }
        $sale = DB::table('penjualan_head')->where('sales_invoice_head_id', $invoice)->value('id');
        $this->get(route('transactions.print', ['penjualans', $sale]))->assertOk()->assertSeeText('SO-5')->assertSeeText('SO-3');
    }

    public function test_saved_draft_keeps_its_unit_price_after_a_master_price_change(): void
    {
        $this->actingAs($this->account('Finance', $this->palembang));
        $branch = ['cabang_id' => $this->palembang];
        $group = DB::table('group_customer')->insertGetId($branch + ['kode' => 'MT', 'nama' => 'Modern Trade']);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'C1', 'nama' => 'Toko', 'group_customer_id' => $group]);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'SKU1', 'nama' => 'Barang', 'isi1' => 1]);
        $this->addSalesStock($item, 50);
        $price = DB::table('harga_jual')->insertGetId($branch + ['barang_id' => $item, 'gorup_customer_id' => $group, 'harga' => 1200.17]);
        $payload = ['customer_id' => $customer, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 0.25, 'dpp' => 1]]];
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $order = DB::table('sales_order_head')->where('customer_id', $customer)->value('id');
        $this->travel(1)->days();
        DB::table('harga_jual')->where('id', $price)->update(['harga' => 1500]);
        $this->get(route('sales-orders.edit', $order))->assertOk()->assertViewHas('lockedPriceRows',
            fn ($rows) => $rows->first()['harga'] === 1200.17);
        $payload['details'][0]['qty'] = 2;
        $this->put(route('sales-orders.update', $order), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_detail', ['sales_order_head_id' => $order, 'unit_price' => 1200.17, 'dpp' => 2400.34]);
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_detail', ['unit_price' => 1500, 'dpp' => 3000]);
    }

    public function test_sales_order_calculates_packaging_quantities_and_restores_each_line_on_edit(): void
    {
        $finance = $this->account('Finance', $this->palembang);
        $customer = DB::table('customer')->insertGetId(['kode' => 'CUS-SO', 'nama' => 'Customer SO', 'cabang_id' => $this->palembang]);
        $item = DB::table('barang')->insertGetId([
            'sku' => 'SO-ISI', 'nama' => 'Barang dengan beberapa satuan', 'cabang_id' => $this->palembang,
            'isi1' => 1, 'isi2' => 6, 'isi3' => 12, 'isi4' => 24,
        ]);
        $this->addSalesStock($item, 51);
        $payload = [
            'customer_id' => $customer,
            'status' => 'draft',
            'cabang_id' => $this->jakarta,
            'details' => [
                ['barang_id' => $item, 'qty' => 1, 'qty_level1' => 3, 'qty_level2' => 1, 'qty_level3' => 1, 'qty_level4' => 1, 'dpp' => 4500],
                ['barang_id' => $item, 'qty' => 1, 'qty_level2' => 1, 'dpp' => 600],
            ],
        ];

        $linkedUser = $this->account('Salesman', $this->palembang);
        DB::table('salesman')->insert(['nama' => 'Salesman Terdaftar', 'kode' => 'LINK', 'cabang_id' => $this->palembang, 'user_id' => $linkedUser->id]);
        $unlinkedId = DB::table('salesman')->insertGetId(['nama' => 'Salesman Tanpa Akun', 'kode' => 'UNLINK', 'cabang_id' => $this->palembang]);
        $this->actingAs($finance)->get(route('sales-orders.create'))->assertOk()->assertDontSee('name="cabang_id"', false)
            ->assertSeeText('No. User '.$linkedUser->username)->assertDontSeeText('Salesman Tanpa Akun');
        $this->post(route('sales-orders.store'), $payload + ['salesman_id' => $unlinkedId])->assertSessionHasErrors('salesman_id');
        $this->post(route('sales-orders.store'), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('sales-orders.index'));

        $order = DB::table('sales_order_head')->where('created_by', $finance->id)->value('id');
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'cabang_id' => $this->palembang]);
        $details = DB::table('sales_order_detail')->where('sales_order_head_id', $order)->orderBy('id')->get(['id', 'qty']);
        $this->assertEquals([45, 6], $details->pluck('qty')->all());
        $this->get(route('sales-orders.edit', $order))->assertOk()->assertDontSee('name="cabang_id"', false)->assertViewHas('detailQtyBreakdowns', [
            $details[0]->id => ['qty_level4' => 1.0, 'qty_level3' => 1.0, 'qty_level2' => 1.0, 'qty_level1' => 3.0],
            $details[1]->id => ['qty_level4' => 0.0, 'qty_level3' => 0.0, 'qty_level2' => 1.0, 'qty_level1' => 0.0],
        ]);
        $this->put(route('sales-orders.update', $order), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'cabang_id' => $this->palembang]);
    }

    public function test_sales_order_explains_missing_warehouse_and_rejects_combined_stock_shortage(): void
    {
        $finance = $this->account('Finance', $this->palembang);
        $customer = DB::table('customer')->insertGetId(['kode' => 'CUS-STK', 'nama' => 'Customer Stok', 'cabang_id' => $this->palembang]);
        $item = DB::table('barang')->insertGetId([
            'sku' => 'SO-STK', 'nama' => 'Barang Stok', 'cabang_id' => $this->palembang, 'isi1' => 1, 'isi2' => 6,
        ]);
        $line = ['barang_id' => $item, 'qty_level2' => 1, 'dpp' => 600];
        $payload = ['customer_id' => $customer, 'status' => 'draft', 'details' => [$line, $line]];
        $createUrl = route('sales-orders.create');

        $this->actingAs($finance)->from($createUrl)->post(route('sales-orders.store'), $payload)->assertSessionHasErrors('stock');
        $this->get($createUrl)->assertOk()->assertSee('Gudang penjualan GDG-M01 belum tersedia untuk cabang ini.');

        $this->addSalesStock($item, 10);
        $this->from($createUrl)->post(route('sales-orders.store'), $payload)->assertSessionHasErrors([
            'details.0.qty' => 'Stok Barang Stok tidak mencukupi. Tersedia 10 PCS, diminta 12 PCS, kurang 2 PCS.',
        ]);
        $this->get($createUrl)->assertOk()->assertSee('kurang 2 PCS.')->assertViewHas('availableStock', [$item => 10.0]);
        $this->assertDatabaseMissing('sales_order_head', ['created_by' => $finance->id]);
    }

    private function addSalesStock(int $item, int $quantity): void
    {
        $warehouse = DB::table('gudang')->insertGetId([
            'kode' => 'GDG-M01', 'nama' => 'Gudang Penjualan', 'cabang_id' => $this->palembang, 'status' => 'active',
        ]);
        DB::table('stok_barang')->insert([
            'barang_id' => $item, 'gudang_id' => $warehouse, 'cabang_id' => $this->palembang, 'qty_available' => $quantity,
        ]);
    }

    public function test_employee_account_uses_the_first_available_username_for_its_role_and_branch(): void
    {
        $actor = $this->account('Power Admin', $this->palembang);
        $employee = $this->employee($this->palembang, 'Pegawai Keuangan Palembang');
        $other = $this->employee($this->jakarta, 'Pegawai Jakarta');
        $inactive = $this->employee($this->palembang, 'Pegawai Nonaktif', 'inactive');
        $this->account('Finance', $this->palembang)->update(['username' => '0021030']);
        $role = Role::where('name', 'Finance')->firstOrFail();

        $this->actingAs($actor)->get(route('human-capital.users.create'))->assertOk()
            ->assertSee('name="pegawai_id"', false)->assertSee('Pegawai Keuangan Palembang')
            ->assertDontSee('Pegawai Jakarta')->assertDontSee('Pegawai Nonaktif')
            ->assertViewHas('usernamePreviews', fn ($previews) => $previews[$this->palembang] === [
                'Power Admin' => '0021001', 'Admin' => '0021020', 'Finance' => '0021031',
                'Operations' => '0021050', 'Warehouse' => '0021070', 'Salesman' => '0021080', 'User' => '0021200',
                'Driver' => '0021301',
            ]);

        $initialPassword = Str::random(24);
        \Illuminate\Support\Facades\Storage::fake('local')->put('private/new-user-password.enc', encrypt($initialPassword, false));
        $payload = [
            'email' => 'finance-employee@example.test', 'role_id' => $role->id,
            'name' => 'Nama Kiriman', 'username' => 'username-kiriman',
        ];
        foreach ([$other, $inactive] as $unavailable) {
            $this->post(route('human-capital.users.store'), $payload + ['pegawai_id' => $unavailable])
                ->assertSessionHasErrors('pegawai_id');
        }
        $this->post(route('human-capital.users.store'), $payload + ['pegawai_id' => $employee])
            ->assertSessionHasNoErrors()->assertRedirect(route('human-capital.users.index'))->assertSessionHas('success', 'User 0021031 berhasil ditambahkan.');
        $user = User::where('username', '0021031')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($initialPassword, $user->password));
        $this->assertSame('Pegawai Keuangan Palembang', $user->name);
        $this->assertSame($this->palembang, $user->cabang_id);
        $this->assertSame($role->id, $user->role_id);
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'user_id' => $user->id]);
        $this->get(route('human-capital.users.create'))->assertOk()->assertDontSee('Pegawai Keuangan Palembang');
        $this->post(route('human-capital.users.store'), array_replace($payload, ['pegawai_id' => $employee, 'email' => 'retry@example.test']))
            ->assertSessionHasErrors('pegawai_id');
        $this->assertDatabaseMissing('users', ['email' => 'retry@example.test']);
    }

    public function test_employee_username_stops_at_the_end_of_the_role_range(): void
    {
        $actor = $this->account('Power Admin', $this->palembang);
        foreach (range(1, 9) as $number) {
            $this->account('Power Admin', $this->palembang)->update(['username' => sprintf('0021%03d', $number)]);
        }
        $last = $this->employee($this->palembang, 'Pegawai Uker Terakhir');
        $next = $this->employee($this->palembang, 'Pegawai Uker Berikutnya');
        $payload = [
            'role_id' => $actor->role_id, 'email' => 'power-admin-last@example.test',
            'password' => 'SecureTest123!', 'password_confirmation' => 'SecureTest123!',
        ];

        $this->actingAs($actor)->post(route('human-capital.users.store'), $payload + ['pegawai_id' => $last])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'User 0021010 berhasil ditambahkan.');
        $this->post(route('human-capital.users.store'), array_replace($payload, ['pegawai_id' => $next, 'email' => 'power-admin-next@example.test']))
            ->assertSessionHasErrors('role_id');
        $this->assertDatabaseHas('pegawai', ['id' => $next, 'user_id' => null]);
        $this->assertDatabaseMissing('users', ['username' => '0021011']);
    }

    private function employee(int $branchId, string $name, string $status = 'active'): int
    {
        $positionId = DB::table('jabatan')->where('cabang_id', $branchId)->value('id')
            ?? DB::table('jabatan')->insertGetId(['kode' => 'OP', 'nama' => 'Operator', 'cabang_id' => $branchId]);

        return DB::table('pegawai')->insertGetId([
            'nip' => Str::random(12), 'nama' => $name, 'cabang_id' => $branchId,
            'jabatan_id' => $positionId, 'tanggal_masuk' => '2026-01-01', 'status' => $status,
        ]);
    }

    public function test_master_import_templates_round_trip_for_all_masters(): void
    {
        (require database_path('migrations/2026_11_22_000004_create_master_imports_table.php'))->up();
        $this->actingAs($this->account('Power Admin', $this->palembang));
        $this->get(route('master-imports.index'))->assertOk()->assertSee('Unduh template Excel');
        DB::table('jabatan')->insert(['kode' => 'J', 'nama' => 'Lapangan', 'kategori' => 'lapangan', 'cabang_id' => $this->palembang]);

        $examples = [
            'jenis-barang' => ['jenis_barang', ['kode' => '0001']],
            'group-barang' => ['group_barang', ['kode' => 'G', 'kode_jenis_barang' => '0001']],
            'satuan' => ['satuan', ['kode' => 'PCS']],
            'supplier' => ['supplier', ['kode' => 'SUP']],
            'gudang' => ['gudang', ['kode' => 'GD']],
            'barang' => ['barang', ['sku' => '00011', 'kode_supplier' => 'SUP', 'kode_gudang' => 'GD', 'kode_satuan' => 'PCS']],
            'group-customer' => ['group_customer', ['kode' => 'GC']],
            'salesman' => ['salesman', ['kode' => 'S']],
            'customer' => ['customer', ['kode' => 'C', 'kode_group_customer' => 'GC', 'kode_salesman' => 'S']],
            'mobil' => ['mobil', ['plat_nomor' => 'B 1234']],
            'pegawai' => ['pegawai', ['nip' => '991012', 'kode_jabatan' => 'J', 'tanggal_masuk' => '2026-11-22', 'grade' => '1', 'salary' => '0', 'tunjangan' => '0']],
        ];
        foreach ($examples as $master => [$table, $values]) {
            $values['nama'] = 'Contoh '.$master;
            $guide = $this->get(route('master-imports.index', ['master' => $master]))->assertOk();
            $template = $this->get(route('master-imports.template', $master))->assertOk()->streamedContent();
            $file = tmpfile();
            try {
                fwrite($file, $template);
                $path = stream_get_meta_data($file)['uri'];
                $book = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx())->load($path);
                $sheet = $book->getActiveSheet();
                foreach ($sheet->getRowIterator(1, 1)->current()->getCellIterator() as $cell) {
                    $field = $cell->getValue();
                    $guide->assertSee('<code>'.e($field).'</code>', false);
                    if (isset($values[$field])) {
                        $sheet->setCellValueExplicit($cell->getColumn().'2', $values[$field], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                }
                (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
                $book->disconnectWorksheets();
                $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('data.xlsx', file_get_contents($path));
                $this->post(route('master-imports.preview', $master), ['file' => $upload])->assertRedirect();
            } finally {
                fclose($file);
            }
            $log = DB::table('master_imports')->where('master', $master)->first();
            $this->assertSame('ready', $log->status, $master.' '.$log->errors);
            $this->assertDatabaseMissing($table, ['nama' => $values['nama']]);
            $this->get(route('master-imports.show', $log->id))->assertOk();
            $this->post(route('master-imports.confirm', $log->id))->assertRedirect();
            $this->assertDatabaseHas('master_imports', ['id' => $log->id, 'status' => 'completed', 'inserted' => 1]);
            $this->assertDatabaseHas($table, ['nama' => $values['nama'], 'cabang_id' => $this->palembang, array_key_first($values) => reset($values)]);
        }
        $this->get(route('master-imports.history'))->assertOk();
    }

    public function test_master_import_validation_ownership_and_atomic_confirmation(): void
    {
        (require database_path('migrations/2026_11_22_000004_create_master_imports_table.php'))->up();
        $actor = $this->account('Power Admin', $this->palembang);
        $this->actingAs($actor);
        $preview = function (string $content) {
            $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('data.csv', $content);
            $this->post(route('master-imports.preview', 'supplier'), ['file' => $upload])->assertRedirect();
            return DB::table('master_imports')->latest('id')->first();
        };
        $duplicate = $preview("kode;nama\nX;Satu\nX;Dua");
        $this->assertSame('failed', $duplicate->status);
        $this->assertArrayHasKey(3, json_decode($duplicate->errors, true));
        $log = $preview("kode,nama\nX,Satu\nY,Dua");
        $this->assertSame('ready', $log->status);
        $confirm = route('master-imports.confirm', $log->id);
        $this->actingAs($this->account('Power Admin', $this->palembang))->post($confirm)->assertNotFound();
        $this->actingAs($this->account('Power Admin', $this->jakarta))->get(route('master-imports.show', $log->id))->assertNotFound();
        $this->actingAs($this->account('Finance', $this->palembang))->get(route('master-imports.template', 'supplier'))->assertForbidden();
        DB::table('supplier')->insert(['kode' => 'Y', 'nama' => 'Sudah ada', 'cabang_id' => $this->palembang]);
        $this->actingAs($actor)->post($confirm)->assertRedirect();
        $this->post($confirm)->assertRedirect();
        $this->assertDatabaseHas('master_imports', ['id' => $log->id, 'status' => 'failed', 'inserted' => 0, 'failed' => 1, 'pending_rows' => null]);
        $this->assertDatabaseMissing('supplier', ['kode' => 'X']);
    }

    private function statusCredentials(): array
    {
        $authenticator = app(\PragmaRX\Google2FA\Google2FA::class);
        $secret = $authenticator->generateSecretKey();
        auth()->user()->forceFill(['two_factor_secret' => encrypt($secret)])->save();
        return ['current_password' => 'password', 'transaction_otp' => $authenticator->getCurrentOtp($secret)];
    }

    public function test_sensitive_status_needs_password_and_fresh_otp_for_the_current_user(): void
    {
        $this->actingAs($this->account('Finance', $this->jakarta));
        $id = DB::table('purchase_order_head')->where('doc_no', 'PO-LAMA')->value('id');
        $url = route('purchase-orders.bulk-status');
        $payload = ['ids' => [$id], 'status' => 'approved'];
        $credentials = $this->statusCredentials();

        $this->put(route('purchase-orders.update', $id), ['status' => 'post'])->assertSessionHasErrors('confirmation');
        $this->post($url, $payload + ['current_password' => 'incorrect'] + $credentials)->assertSessionHasErrors('confirmation');
        $this->post($url, $payload + ['transaction_otp' => 'invalid'] + $credentials)->assertSessionHasErrors('confirmation');
        $this->assertArrayNotHasKey('transaction_otp', session('_old_input', []));
        $this->assertArrayNotHasKey('current_password', session('_old_input', []));
        $this->assertDatabaseMissing('purchase_order_head', ['id' => $id, 'status' => 'approved']);
        $this->post($url, ['status' => 'approved'] + $credentials)
            ->assertSessionHasErrors(['ids' => 'Centang minimal satu transaksi yang ingin diubah statusnya.']);
        $this->post($url, $payload + $credentials)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_order_head', ['id' => $id, 'status' => 'approved']);
        $this->post($url, $payload + $credentials)->assertSessionHasErrors('confirmation');
    }

    private function account(string $role, ?int $branchId): User
    {
        $account = User::factory()->create([
            'username' => 'branch_'.Str::lower(Str::random(12)),
            'role_id' => Role::where('name', $role)->value('id'),
            'two_factor_secret' => encrypt('branch-test-only'),
            'two_factor_confirmed_at' => now(),
        ]);
        $account->forceFill(['cabang_id' => $branchId])->save();

        return $account;
    }
}
