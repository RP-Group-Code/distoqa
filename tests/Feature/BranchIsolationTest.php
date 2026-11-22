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
        $this->post(route('purchase-orders.bulk-status'), ['ids' => [$order->id], 'status' => 'approved'])->assertSessionHasErrors('ids.0');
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
                $this->post(route($route.'.bulk-status'), ['ids' => [$draft], 'status' => 'approved'])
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
        $this->post(route('deliveries.bulk-status'), ['ids' => [$delivery], 'status' => 'delivered'])
            ->assertRedirect(route('deliveries.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'post']);

        $load = DB::table('load_barang_head')->insertGetId([
            'sales_order_head_id' => $order, 'delivery_head_id' => $delivery, 'gudang_id' => $warehouse,
            'cabang_id' => $this->palembang, 'doc_no' => 'LOAD-POSTING-UJI', 'status' => 'draft',
        ]);
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load], 'status' => 'loaded'])
            ->assertRedirect(route('warehouse-loads.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('delivery_head', ['id' => $delivery, 'status' => 'post']);
        $this->get(route('deliveries.edit', $delivery))->assertForbidden();

        $this->get(route('stocks.index'))->assertOk()->assertSee('Produk Palembang')->assertDontSee('Produk Jakarta');
        $otherStock = DB::table('stok_barang')->where('cabang_id', $this->jakarta)->value('id');
        $this->get(route('stocks.edit', $otherStock))->assertNotFound();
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
        $order = DB::table('sales_order_head')->insertGetId($branch + ['customer_id' => $customer, 'doc_no' => 'DRV-SO', 'status' => 'post']);
        $delivery = DB::table('delivery_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'doc_no' => 'DRV-DO', 'status' => 'delivered']);
        DB::table('delivery_detail')->insert(['delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => 3]);
        $this->post(route('warehouse-loads.store'), [
            'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'mobil_id' => $car,
            'doc_no' => 'LOAD-UJI', 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 3]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('warehouse-loads.index'));
        $load = DB::table('load_barang_head')->where('mobil_id', $car)->first();
        $this->assertEquals($driver->id, $load->driver_user_id);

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

        $this->actingAs($ops)->put(route('warehouse-loads.update', $load->id), [
            'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'mobil_id' => $secondCar,
            'doc_no' => $load->doc_no, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 3]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('warehouse-loads.index'));
        $this->assertDatabaseHas('load_barang_head', ['id' => $load->id, 'mobil_id' => $secondCar, 'driver_user_id' => $replacement->id]);
        $this->actingAs($replacement)->get(route('mobile.listing', 'loads'))->assertOk()->assertSee($load->doc_no);
        $this->actingAs($driver)->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);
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

        $this->actingAs($finance)->get(route('sales-orders.create'))->assertOk()->assertDontSee('name="cabang_id"', false);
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

        $payload = [
            'email' => 'finance-employee@example.test', 'role_id' => $role->id,
            'password' => 'SecureTest123!', 'password_confirmation' => 'SecureTest123!',
            'name' => 'Nama Kiriman', 'username' => 'username-kiriman',
        ];
        foreach ([$other, $inactive] as $unavailable) {
            $this->post(route('human-capital.users.store'), $payload + ['pegawai_id' => $unavailable])
                ->assertSessionHasErrors('pegawai_id');
        }
        $this->post(route('human-capital.users.store'), $payload + ['pegawai_id' => $employee])
            ->assertSessionHasNoErrors()->assertRedirect(route('human-capital.users.index'))->assertSessionHas('success', 'User 0021031 berhasil ditambahkan.');
        $user = User::where('username', '0021031')->firstOrFail();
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
