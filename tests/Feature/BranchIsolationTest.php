<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
            '2026_07_06_151155_add_cabang_id_to_pembelian_head_table.php',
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
        (require database_path('migrations/2026_12_13_000001_create_delivery_receipts.php'))->up();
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

    public function test_late_purchase_branch_migration_preserves_the_branch_foreign_key(): void
    {
        $migration = require database_path('migrations/2026_07_06_151155_add_cabang_id_to_pembelian_head_table.php');
        $migration->up();
        $migration->down();

        $this->assertTrue(Schema::hasColumn('pembelian_head', 'cabang_id'));
        $keys = collect(Schema::getForeignKeys('pembelian_head'))->where('columns', ['cabang_id']);
        $this->assertSame(['cabang'], $keys->pluck('foreign_table')->all());
    }

    public function test_item_barcodes_and_batch_expiry_are_scoped_to_the_item(): void
    {
        (require database_path('migrations/2026_12_31_000001_add_expiry_tracking_to_barang.php'))->up();
        $this->actingAs($this->account('Power Admin', $this->palembang));
        $this->get(route('items.create'))->assertOk()->assertSee('barcode internal')->assertSee('Masa Simpan');
        $payload = ['sku' => 'A01', 'nama' => 'Susu', 'status' => 'active', 'track_expiry' => '1', 'shelf_life_days' => 90];
        $this->post(route('items.store'), $payload + ['barcode' => ''])->assertSessionHasNoErrors();
        $item = DB::table('barang')->where('sku', 'A01')->first();
        $this->assertMatchesRegularExpression('/^BRG[0-9]{12}$/', $item->barcode);
        $this->assertDatabaseHas('barang', [
            'id' => $item->id, 'cabang_id' => $this->palembang, 'track_expiry' => 1, 'shelf_life_days' => 90,
        ]);
        $this->get(route('items.edit', $item->id))->assertOk()->assertSee($item->barcode)->assertSee('value="1" selected', false);
        $this->put(route('items.update', $item->id), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('barang', ['id' => $item->id, 'barcode' => $item->barcode]);

        DB::table('barang_batch')->insert([
            ['barang_id' => $item->id, 'batch_no' => 'B1', 'expiry_date' => '2027-03-01'],
            ['barang_id' => $item->id, 'batch_no' => 'B2', 'expiry_date' => '2027-04-01'],
        ]);
        $this->assertSame(0, DB::table('barang_batch')->insertOrIgnore([
            'barang_id' => $item->id, 'batch_no' => 'B1', 'expiry_date' => '2027-05-01',
        ]));
        $this->assertSame(2, DB::table('barang_batch')->where('barang_id', $item->id)->count());

        $manual = ['sku' => 'A02', 'barcode' => '0012345'] + $payload;
        $this->post(route('items.store'), $manual)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('barang', ['sku' => 'A02', 'barcode' => '0012345']);
        $this->post(route('items.store'), ['sku' => 'A03', 'shelf_life_days' => -1, 'track_expiry' => 2] + $manual)
            ->assertSessionHasErrors(['barcode', 'shelf_life_days', 'track_expiry']);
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

        $this->actingAs($actor)->post(route('purchase-orders.store'), $payload)
            ->assertSessionHasErrors(['details.0.barang_id', 'cabang_id']);
        $payload['details'][0]['barang_id'] = $item;
        unset($payload['cabang_id']);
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
                    ->assertDontSee('action="'.route($route.'.destroy', $locked).'"', false)
                    ->assertSee('type="button" disabled', false);

                foreach ([$staff, $powerAdmin] as $actor) {
                    $this->actingAs($actor)->get($lockedEditUrl)->assertForbidden();
                    $this->delete(route($route.'.destroy', $locked))->assertForbidden();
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

            if ($route === 'purchase-invoices') {
                $purchase = DB::table('pembelian_head')->insertGetId($branch + [
                    'supplier_id' => $supplier, 'purchase_invoice_head_id' => $draft, 'doc_no' => 'LOCK-FINAL', 'status' => 'post',
                ]);
                $this->delete(route($route.'.destroy', $draft))->assertForbidden();
                $this->assertDatabaseHas('pembelian_head', ['id' => $purchase, 'deleted_at' => null]);
                $this->assertDatabaseHas($table, ['id' => $draft, 'deleted_at' => null]);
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
        $tooMany = $payload;
        $tooMany['details'][0]['qty'] = 3;
        $this->post(route('deliveries.store'), $tooMany)->assertSessionHasErrors('details.0.qty');
        $this->post(route('deliveries.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('deliveries.index'));
        $order = $orderIds[$this->palembang];
        $this->assertDatabaseHas('delivery_head', ['sales_order_head_id' => $order, 'cabang_id' => $this->palembang, 'created_by' => $operator->id]);
        $delivery = DB::table('delivery_head')->where('sales_order_head_id', $order)->value('id');
        $this->get(route('deliveries.create'))->assertOk()->assertDontSee('SO-Palembang');
        $this->post(route('deliveries.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->assertSame(1, DB::table('delivery_head')->where('sales_order_head_id', $order)->count());
        $this->get(route('deliveries.edit', $delivery))->assertOk()->assertSee('SO-Palembang');
        $this->put(route('deliveries.update', $delivery), $payload)->assertSessionHasNoErrors();
        $this->post(route('deliveries.bulk-status'), ['ids' => [$delivery], 'status' => 'delivered'] + $this->statusCredentials())
            ->assertRedirect(route('deliveries.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'approved']);

        $load = DB::table('load_barang_head')->insertGetId([
            'sales_order_head_id' => $order, 'delivery_head_id' => $delivery, 'gudang_id' => $warehouse,
            'cabang_id' => $this->palembang, 'doc_no' => 'LOAD-POSTING-UJI', 'status' => 'draft',
        ]);
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load], 'status' => 'loaded'] + $this->statusCredentials())
            ->assertSessionHasErrors('gudang_id');
        $this->assertDatabaseHas('load_barang_head', ['id' => $load, 'status' => 'draft']);
        $this->addSalesStock($itemIds[$this->palembang], 4);
        $target = DB::table('gudang')->insertGetId(['cabang_id' => $this->palembang, 'kode' => 'GDG-LD01', 'nama' => 'Loading']);
        DB::table('load_barang_head')->where('id', $load)->update(['gudang_id' => $target]);
        DB::table('load_barang_detail')->insert(['load_barang_head_id' => $load, 'delivery_head_id' => $delivery, 'barang_id' => $itemIds[$this->palembang], 'qty' => 2]);
        // The warehouse has stock reserved for a different SO for the same SKU.
        $otherOrder = DB::table('sales_order_head')->insertGetId([
            'customer_id' => DB::table('sales_order_head')->where('id', $order)->value('customer_id'),
            'doc_no' => 'SO-OTHER', 'status' => 'approved', 'cabang_id' => $this->palembang,
        ]);
        $item = $itemIds[$this->palembang];
        DB::table('sales_order_detail')->insert(['sales_order_head_id' => $otherOrder, 'barang_id' => $item, 'qty' => 2]);
        \App\Support\StockMutationSync::syncSalesOrder(\App\Models\SalesOrder::findOrFail($otherOrder));
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load], 'status' => 'loaded'] + $this->statusCredentials())
            ->assertSessionHasErrors('details');
        $this->assertDatabaseMissing('stok_kartu', ['trx_type' => 'warehouse_load', 'trx_id' => $load]);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_reserved' => 2, 'qty_available' => 2]);
        \App\Support\StockMutationSync::syncSalesOrder(\App\Models\SalesOrder::findOrFail($order));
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
        $this->actingAs($operator)->get(route('warehouse-loads.index'))->assertOk();
        foreach ($orders as $orderId) {
            \App\Support\StockMutationSync::syncSalesOrder(\App\Models\SalesOrder::findOrFail($orderId));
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
        $sourceWarehouse = DB::table('gudang')->where('kode', 'GDG-M01')->value('id');
        $this->assertDatabaseHas('stok_barang', ['gudang_id' => $sourceWarehouse, 'barang_id' => $item, 'qty_available' => 13, 'qty_reserved' => 0]);
        $this->assertDatabaseHas('stok_barang', ['gudang_id' => $warehouse, 'barang_id' => $item, 'qty_available' => 7]);
        $cards = DB::table('stok_kartu')->where('trx_type', 'warehouse_load')->where('trx_id', $load->id);
        $this->assertEquals(7, (clone $cards)->where('gudang_id', $sourceWarehouse)->sum('qty_out'));
        $this->assertEquals(7, (clone $cards)->where('gudang_id', $warehouse)->sum('qty_in'));
        $this->assertEquals(7, (clone $cards)->where('gudang_id', $warehouse)->latest('id')->value('balance'));
        $before = (clone $cards)->orderBy('id')->pluck('id')->all();
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load->id], 'status' => 'loaded'] + $this->statusCredentials())->assertSessionHasNoErrors();
        $this->assertSame($before, (clone $cards)->orderBy('id')->pluck('id')->all());
        foreach ($deliveries as $delivery) {
            $this->assertDatabaseHas('delivery_head', ['id' => $delivery, 'status' => 'post']);
        }
        $this->assertEquals(5, \App\Support\StockMutationSync::loadedQuantitiesBySalesOrder($orders[1])[$item]);
        $this->actingAs($salesman)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertSeeText('Toko 5')->assertDontSeeText('Toko 2');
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
        $this->get(route('mobile.listing', 'orders'))->assertRedirect(route('mobile.dashboard'));
        $this->post(route('mobile.customers.store'))->assertForbidden();
        $this->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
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
        $this->actingAs($unlinked)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->post(route('mobile.sales-orders.store'), $payload)->assertSessionHasErrors('salesman_id');
        $this->assertDatabaseMissing('sales_order_head', ['created_by' => $unlinked->id]);
        $this->actingAs($salesman)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->post(route('mobile.sales-orders.store'), array_replace($payload, [
            'details' => [array_replace($payload['details'][0], ['unit_level' => 3])],
        ]))->assertSessionHasErrors('details.0.unit_level');
        $this->post(route('mobile.sales-orders.store'), array_replace($payload, [
            'details' => [array_replace($payload['details'][0], ['disc' => 101])],
        ]))->assertSessionHasErrors('details.0.disc');
        $this->post(route('mobile.sales-orders.store'), array_replace($payload, [
            'details' => [$payload['details'][0], ['barang_id' => $item, 'unit_level' => 1, 'quantity' => 9]],
        ]))->assertSessionHasErrors('details.0.quantity');
        $this->get(route('mobile.sales-orders.create'))->assertOk()->assertSeeText('kurang 1 satuan dasar.');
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

        $this->actingAs($otherSalesman)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'orders'))->assertOk()->assertDontSeeText($order->doc_no);
        $this->get(route('mobile.sales-orders.edit', $order->id))->assertNotFound();
        $this->put(route('mobile.sales-orders.update', $order->id), $payload)->assertNotFound();
        $this->delete(route('mobile.sales-orders.destroy', $order->id))->assertNotFound();

        $status = DB::table('sales_order_head')->where('id', $order->id);
        $status->update(['status' => 'approved']);
        $this->actingAs($salesman)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->delete(route('mobile.sales-orders.destroy', $order->id))->assertForbidden();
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
        $this->get(route('mobile.listing', 'cars'))->assertRedirect(route('mobile.dashboard'));
        $this->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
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
        $this->actingAs($replacement)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'cars'))->assertOk()->assertSee('BG 1234 MO');
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);
        $this->actingAs($driver)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertSee($load->doc_no);
        $this->actingAs($otherBranch)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -6.2087634, 'longitude' => 106.8455990, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);

        $this->actingAs($ops)->get(route('warehouse-loads.edit', $load->id))->assertOk()
            ->assertSeeText('Salesman Muatan')->assertSee('2026-11-23')->assertSee('data-driver="'.e($driver->name).'"', false);
        $this->put(route('warehouse-loads.update', $load->id), [
            'tanggal_keberangkatan' => '2026-11-24',
            'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'mobil_id' => $secondCar,
            'doc_no' => $load->doc_no, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 3]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('warehouse-loads.index'));
        $this->assertDatabaseHas('load_barang_head', ['id' => $load->id, 'tanggal_keberangkatan' => '2026-11-24', 'mobil_id' => $secondCar, 'driver_user_id' => $replacement->id]);
        $this->actingAs($replacement)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertSee($load->doc_no);
        $this->actingAs($driver)->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343, 'longitude' => 104.7565543, 'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'loads'))->assertOk()->assertDontSee($load->doc_no);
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
        // A master price can change while this draft is still within its 12-hour reservation.
        $this->travel(1)->hours();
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
        $this->post(route('sales-orders.bulk-status'), ['ids' => [$order], 'status' => 'approved'] + $this->statusCredentials())
            ->assertSessionHasNoErrors();
        $this->actingAs($this->account('Warehouse', $this->palembang));
        $target = DB::table('gudang')->insertGetId(['kode' => 'GDG-LD01', 'nama' => 'Loading', 'cabang_id' => $this->palembang]);
        $this->get(route('deliveries.create'))->assertOk();
        $this->post(route('deliveries.store'), ['sales_order_head_id' => $order, 'status' => 'draft',
            'details' => [['barang_id' => $item, 'qty' => 48]]])->assertSessionHasNoErrors();
        $delivery = DB::table('delivery_head')->where('sales_order_head_id', $order)->value('id');
        $this->post(route('deliveries.bulk-status'), ['ids' => [$delivery], 'status' => 'delivered'] + $this->statusCredentials())
            ->assertSessionHasNoErrors();
        $this->post(route('warehouse-loads.store'), ['delivery_ids' => [$delivery], 'gudang_id' => $target,
            'tanggal_keberangkatan' => '2026-11-29', 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 48]]])
            ->assertSessionHasNoErrors();
        $load = DB::table('load_barang_head')->where('delivery_head_id', $delivery)->value('id');
        $this->assertDatabaseMissing('stok_kartu', ['trx_type' => 'warehouse_load', 'trx_id' => $load]);
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load], 'status' => 'loaded'] + $this->statusCredentials())
            ->assertSessionHasNoErrors();
        $source = DB::table('gudang')->where('kode', 'GDG-M01')->value('id');
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'gudang_id' => $source, 'qty_available' => 0, 'qty_reserved' => 3]);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'gudang_id' => $target, 'qty_available' => 48]);
        $this->assertDatabaseHas('stok_kartu', ['trx_type' => 'warehouse_load', 'trx_id' => $load, 'gudang_id' => $source, 'qty_out' => 48]);
        $this->assertDatabaseHas('stok_kartu', ['trx_type' => 'warehouse_load', 'trx_id' => $load, 'gudang_id' => $target, 'qty_in' => 48, 'balance' => 48]);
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

    public function test_reactivating_order_cannot_reserve_stock_already_locked_by_another_order(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $finance = $this->account('Finance', $this->palembang);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'CUS', 'nama' => 'Customer']);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'SKU', 'nama' => 'Barang Uji']);
        $this->addSalesStock($item, 10);
        $orders = [];
        foreach ([8, 3] as $qty) {
            $orders[] = $id = DB::table('sales_order_head')->insertGetId($branch + [
                'customer_id' => $customer, 'doc_no' => 'ORDER-'.$qty, 'status' => 'cancelled',
            ]);
            DB::table('sales_order_detail')->insert(['sales_order_head_id' => $id, 'barang_id' => $item, 'qty' => $qty]);
        }
        $url = route('sales-orders.bulk-status');
        $this->actingAs($finance)->post($url, ['ids' => [$orders[0]], 'status' => 'approved'] + $this->statusCredentials())
            ->assertSessionHasNoErrors();
        $this->post($url, ['ids' => [$orders[1]], 'status' => 'draft'])->assertSessionHasErrors('details');
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 2, 'qty_reserved' => 8]);
        $this->assertDatabaseHas('sales_order_head', ['id' => $orders[1], 'status' => 'cancelled']);
        $this->assertDatabaseMissing('stok_kartu', ['trx_type' => 'sales_order', 'trx_id' => $orders[1]]);
    }

    public function test_sales_order_stock_total_matches_master_balance_in_smallest_units(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $pcs = DB::table('satuan')->insertGetId($branch + ['kode' => 'PCS', 'nama' => 'PCS']);
        $pack = DB::table('satuan')->insertGetId($branch + ['kode' => 'PACK', 'nama' => 'PACK']);
        $dus = DB::table('satuan')->insertGetId($branch + ['kode' => 'DUS', 'nama' => 'DUS']);
        $item = DB::table('barang')->insertGetId($branch + [
            'sku' => 'SNK-UNIT', 'nama' => 'Barang Uji Satuan',
            'satuan_id' => $pcs, 'satuan2' => $pack, 'satuan3' => $dus,
            'isi1' => 1, 'isi2' => 10, 'isi3' => 40,
        ]);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'CUS-UNIT', 'nama' => 'Customer Satuan']);
        $this->addSalesStock($item, 57);
        $master = DB::table('gudang')->where('kode', 'GDG-M01')->value('id');
        $other = DB::table('gudang')->insertGetId($branch + ['kode' => 'GDG-M02', 'nama' => 'Master 02']);
        DB::table('stok_barang')->insert($branch + ['barang_id' => $item, 'gudang_id' => $other, 'qty_available' => 195]);

        $this->actingAs($this->account('Power Admin', $this->palembang));
        $this->get(route('sales-orders.create'))->assertOk()
            ->assertViewHas('availableStock', [$item => 57.0])
            ->assertViewHas('itemStockLabels', [$item => '57,00 PCS (GDG-M01) — Rincian: PCS : 7 + PACK : 1 + DUS : 1']);
        $this->get(route('stocks.index', ['barang_id' => $item, 'gudang_id' => $master]))
            ->assertOk()->assertSeeText('Satuan terkecil: PCS')
            ->assertViewHas('stocks', fn ($rows) => $rows->count() === 1 && (float) $rows->first()->qty_available === 57.0);
        $stock = DB::table('stok_barang')->where('barang_id', $item)->where('gudang_id', $master)->value('id');
        $this->get(route('stocks.edit', $stock))->assertOk()->assertSeeText('Stok Tersedia (satuan terkecil)');
        $this->post(route('sales-orders.store'), [
            'customer_id' => $customer, 'status' => 'draft',
            'details' => [['barang_id' => $item, 'qty_level2' => 1, 'dpp' => 100]],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_detail', ['barang_id' => $item, 'qty' => 10]);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'gudang_id' => $master, 'qty_available' => 47, 'qty_reserved' => 10]);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'gudang_id' => $other, 'qty_available' => 195]);
        $this->get(route('sales-orders.create'))->assertOk()->assertViewHas('availableStock', [$item => 47.0]);
    }

    public function test_palembang_stock_report_filters_detail_subtotals_and_quantity_columns(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'PLB-01', 'nama' => 'Produk Utama']);
        $other = DB::table('barang')->insertGetId($branch + ['sku' => 'PLB-02', 'nama' => 'Produk Lain']);
        $this->addSalesStock($item, 75);
        $warehouse = DB::table('gudang')->where('kode', 'GDG-LEGACY')->value('id');
        foreach ([$item, $other] as $id) {
            DB::table('stok_barang')->insert($branch + ['barang_id' => $id, 'gudang_id' => $warehouse,
                'qty_available' => 4, 'qty_reserved' => 2, 'qty_damaged' => 1.25]);
        }

        $this->actingAs($this->account('Warehouse', $this->palembang))
            ->get(route('stocks.index', ['barang' => 'PLB-01', 'gudang_id' => $warehouse, 'columns' => ['qty_damaged']]))
            ->assertOk()->assertViewHas('stocks', fn ($stocks) => $stocks->count() === 1 && $stocks->first()->barang_id == $item)
            ->assertViewHas('columns', ['qty_damaged' => 'Qty Damaged'])
            ->assertViewHas('stockSubtotals', fn ($rows) => $rows->count() === 1 && $rows->first()->subtotal_qty == 6)
            ->assertSee('data-quantity="1.25"', false);
        $this->get(route('stocks.index', ['barang_id' => $other]))
            ->assertOk()->assertSee('name="barang_id"', false)
            ->assertViewHas('stocks', fn ($rows) => $rows->pluck('barang_id')->all() === [$other])
            ->assertViewHas('stockSubtotals', fn ($rows) => $rows->pluck('barang_id')->all() === [$other]);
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

    public function test_profile_only_displays_the_signed_in_employees_details(): void
    {
        $user = $this->account('Finance', $this->palembang);
        $employee = $this->employee($this->palembang, 'Pegawai Keuangan');
        $other = $this->employee($this->palembang, 'Pegawai Lain');
        DB::table('pegawai')->where('id', $employee)->update(['user_id' => $user->id, 'alamat' => 'Jl. Uji Palembang']);

        $this->actingAs($user)->get(route('profile.detail', ['pegawai_id' => $other]))
            ->assertOk()->assertSeeText('Pegawai Keuangan')->assertSeeText('Jl. Uji Palembang')
            ->assertSeeText('01/01/2026')->assertSeeText('Cabang Palembang (0021)')
            ->assertSee(route('profile.show'))->assertDontSeeText('Pegawai Lain');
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

    public function test_fulfillment_uses_received_quantities_per_line_and_not_do_loading_or_payment(): void
    {
        [$order, $delivery, $load, $lines] = $this->receiptFixture();
        $url = route('sales-orders.fulfillment', $order);
        $this->get($url)->assertOk()->assertViewHas('progress', fn ($p) => $p['status'] === 'Belum Dipenuhi');
        $customer = DB::table('sales_order_head')->where('id', $order)->value('customer_id');
        DB::table('sales_invoice_head')->insert(['customer_id' => $customer, 'load_barang_head_id' => $load,
            'cabang_id' => $this->palembang, 'doc_no' => 'PAID-NO-RECEIPT', 'payment_status' => 'paid']);
        $this->get($url)->assertOk()->assertViewHas('progress', fn ($p) => $p['status'] === 'Belum Dipenuhi');
        $payload = $this->receiptPayload($delivery, $load, [$lines[0] => 4]);
        $this->post(route('delivery-receipts.store', $order), $payload)->assertSessionHasNoErrors()->assertRedirect($url);
        $this->get($url)->assertOk()->assertViewHas('progress', fn ($p) => $p['status'] === 'Sebagian Dipenuhi');
        $this->post(route('delivery-receipts.store', $order), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('delivery_receipts', 1);
        $this->assertDatabaseCount('delivery_receipt_lines', 1);
        $this->post(route('delivery-receipts.store', $order), $this->receiptPayload($delivery, $load, [$lines[1] => 3]))->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertViewHas('progress', fn ($p) => $p['status'] === 'Terpenuhi');
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'approved']);
        $this->get(route('sales-orders.index'))->assertOk()->assertSeeText('Status Dokumen')->assertSeeText('Status Pemenuhan')
            ->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 0);
        $this->post(route('warehouse-loads.bulk-status'), ['ids' => [$load], 'status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('load_barang_head', ['id' => $load, 'status' => 'loaded']);
    }

    public function test_stock_fulfillment_badge_uses_posted_load_quantities_and_is_before_action(): void
    {
        [$order, $delivery, $load] = $this->receiptFixture();
        $url = route('sales-orders.index');
        $this->get($url)->assertOk()->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 0);
        DB::table('load_barang_head')->where('id', $load)->update(['status' => 'post']);
        DB::table('load_barang_detail')->where('load_barang_head_id', $load)->update(['qty' => 5]);
        $this->get($url)->assertOk()->assertSee('71,43%')
            ->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] === 71.43 && ! $rows[$order]['complete']);
        DB::table('load_barang_detail')->where('load_barang_head_id', $load)->update(['qty' => 7]);
        $this->get($url)->assertOk()->assertSeeInOrder(['Created At', 'Status Pemenuhan', 'Action'])
            ->assertSee('so-fulfillment is-complete', false)->assertSee('100%')
            ->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 100 && $rows[$order]['complete']);
        $this->assertDatabaseCount('delivery_receipts', 0);
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'approved']);
        $this->get(route('deliveries.index'))->assertOk()->assertDontSee('href="'.route('sales-orders.fulfillment', $order).'"', false);
        foreach (['draft', 'loaded', 'cancelled'] as $status) {
            DB::table('load_barang_head')->where('id', $load)->update(['status' => $status]);
            $this->get($url)->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 0);
        }
        DB::table('load_barang_head')->where('id', $load)->update(['status' => 'post', 'deleted_at' => now()]);
        $this->get($url)->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 0);
    }

    public function test_posted_stock_progress_caps_each_sku_and_respects_detail_do_and_branch(): void
    {
        [$order, $delivery, $load, $lines] = $this->receiptFixture();
        $branch = ['cabang_id' => $this->palembang];
        $secondItem = DB::table('barang')->insertGetId($branch + ['sku' => 'POD-SECOND', 'nama' => 'Barang Kedua']);
        DB::table('sales_order_detail')->insert(['sales_order_head_id' => $order, 'barang_id' => $secondItem, 'qty' => 3]);
        DB::table('load_barang_head')->where('id', $load)->update(['status' => 'post']);
        DB::table('load_barang_detail')->where('load_barang_head_id', $load)->update(['qty' => 100, 'delivery_head_id' => null]);
        // Extra units of the first SKU cannot cover missing units of the second SKU,
        // and the two price lines of the first SKU cannot consume its load twice.
        $this->get(route('sales-orders.index'))->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 70 && ! $rows[$order]['complete']);
        $otherOrder = DB::table('sales_order_head')->insertGetId($branch + [
            'customer_id' => DB::table('sales_order_head')->where('id', $order)->value('customer_id'), 'doc_no' => 'OTHER-SO-PROGRESS', 'status' => 'approved',
        ]);
        $otherDo = DB::table('delivery_head')->insertGetId($branch + ['sales_order_head_id' => $otherOrder, 'doc_no' => 'OTHER-DO-PROGRESS', 'status' => 'post']);
        $detail = DB::table('load_barang_detail')->insertGetId(['load_barang_head_id' => $load, 'delivery_head_id' => $otherDo, 'barang_id' => $secondItem, 'qty' => 3]);
        $this->get(route('sales-orders.index'))->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 70);
        DB::table('load_barang_detail')->where('id', $detail)->update(['delivery_head_id' => $delivery]);
        $this->get(route('sales-orders.index'))->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 100 && $rows[$order]['complete']);
        DB::table('load_barang_head')->where('id', $load)->update(['cabang_id' => $this->jakarta]);
        $this->get(route('sales-orders.index'))->assertViewHas('fulfillment', fn ($rows) => $rows[$order]['percentage'] == 0);
    }

    public function test_receipts_reject_excess_unknown_lines_draft_loads_and_cross_branch_access(): void
    {
        [$order, $delivery, $load, $lines] = $this->receiptFixture();
        $url = route('delivery-receipts.store', $order);
        $this->post($url, $this->receiptPayload($delivery, $load, [$lines[0] => 5]))->assertSessionHasErrors('lines.0.qty');
        $this->post($url, $this->receiptPayload($delivery, $load, [999999 => 1]))->assertSessionHasErrors('lines.0.qty');
        DB::table('load_barang_detail')->where('load_barang_head_id', $load)->update(['qty' => 5]);
        // Two price lines share a SKU: their combined receipt cannot exceed the physical load.
        $this->post($url, $this->receiptPayload($delivery, $load, [$lines[0] => 4, $lines[1] => 2]))->assertSessionHasErrors('lines.1.qty');
        DB::table('load_barang_head')->where('id', $load)->update(['status' => 'draft']);
        $this->post($url, $this->receiptPayload($delivery, $load, [$lines[0] => 1]))->assertSessionHasErrors('lines');
        DB::table('load_barang_head')->where('id', $load)->update(['status' => 'loaded']);
        $this->actingAs($this->account('Finance', $this->jakarta));
        $this->get(route('sales-orders.fulfillment', $order))->assertNotFound();
        $this->post($url, $this->receiptPayload($delivery, $load, [$lines[0] => 1]))->assertNotFound();
        $this->actingAs($this->account('Salesman', $this->palembang));
        $this->post($url, $this->receiptPayload($delivery, $load, [$lines[0] => 1]))->assertForbidden();
        $this->assertDatabaseCount('delivery_receipts', 0);
    }

    public function test_partial_delivery_allocations_include_drafts_and_never_post_the_so(): void
    {
        [$order, $delivery, $load, $lines] = $this->receiptFixture();
        DB::table('load_barang_detail')->where('load_barang_head_id', $load)->delete();
        DB::table('load_barang_head')->where('id', $load)->delete();
        DB::table('delivery_detail')->where('delivery_head_id', $delivery)->update(['qty' => 4]);
        DB::table('delivery_head')->where('id', $delivery)->update(['status' => 'draft']);
        $item = DB::table('sales_order_detail')->where('id', $lines[0])->value('barang_id');
        $payload = ['sales_order_head_id' => $order, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 4]]];
        $this->get(route('deliveries.create'))->assertOk()->assertViewHas('salesOrders', fn ($rows) => (float) $rows->firstWhere('id', $order)->details->sum('qty') === 3.0);
        $this->post(route('deliveries.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $payload['details'][0]['qty'] = 3;
        $this->post(route('deliveries.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('delivery_head')->where('sales_order_head_id', $order)->count());
        $this->post(route('deliveries.bulk-status'), ['ids' => [$delivery], 'status' => 'delivered'] + $this->statusCredentials())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'approved']);
        $this->post(route('deliveries.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->get(route('sales-orders.fulfillment', $order))->assertViewHas('progress', fn ($p) => $p['status'] === 'Belum Dipenuhi');
    }

    public function test_partial_loading_releases_unloaded_plan_for_a_followup_do_without_double_receipt(): void
    {
        [$order, $delivery, $load, $lines] = $this->receiptFixture();
        DB::table('load_barang_detail')->where('load_barang_head_id', $load)->update(['qty' => 5]);
        $item = DB::table('sales_order_detail')->where('id', $lines[0])->value('barang_id');
        $payload = ['sales_order_head_id' => $order, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 2]]];
        $this->get(route('deliveries.create'))->assertOk()->assertViewHas('salesOrders', fn ($rows) => (float) $rows->firstWhere('id', $order)->details->sum('qty') === 2.0);
        $this->post(route('deliveries.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('deliveries.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->post(route('delivery-receipts.store', $order), $this->receiptPayload($delivery, $load, [$lines[0] => 4, $lines[1] => 1]))->assertSessionHasNoErrors();
        $this->get(route('sales-orders.fulfillment', $order))->assertViewHas('progress', fn ($p) => $p['status'] === 'Sebagian Dipenuhi');
        $this->post(route('delivery-receipts.store', $order), $this->receiptPayload($delivery, $load, [$lines[1] => 2]))->assertSessionHasErrors('lines.0.qty');
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'approved']);
    }

    public function test_receipt_is_atomic_and_successful_action_is_logged_once(): void
    {
        (require database_path('migrations/2026_12_12_000001_create_user_activity_tables.php'))->up();
        [$order, $delivery, $load, $lines] = $this->receiptFixture();
        $url = route('delivery-receipts.store', $order);
        $payload = $this->receiptPayload($delivery, $load, [$lines[0] => 4]);
        DB::unprepared("CREATE TRIGGER reject_receipt_line BEFORE INSERT ON delivery_receipt_lines BEGIN SELECT RAISE(ABORT, 'test rollback'); END");
        $this->post($url, $payload)->assertStatus(500);
        $this->assertDatabaseCount('delivery_receipts', 0);
        $this->assertDatabaseMissing('user_activity_logs', ['document_type' => 'delivery_receipts']);
        DB::unprepared('DROP TRIGGER reject_receipt_line');
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('user_activity_logs', ['document_type' => 'delivery_receipts', 'action' => 'Created Konfirmasi Penerimaan']);
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('user_activity_logs')->where('document_type', 'delivery_receipts')->count());
    }

    private function receiptFixture(): array
    {
        $actor = $this->account('Power Admin', $this->palembang);
        $this->actingAs($actor);
        $branch = ['cabang_id' => $this->palembang];
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'POD-C', 'nama' => 'Customer Penerimaan']);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'POD-I', 'nama' => 'Barang Penerimaan', 'isi1' => 1]);
        $order = DB::table('sales_order_head')->insertGetId($branch + ['customer_id' => $customer, 'doc_no' => 'SO-POD', 'status' => 'approved']);
        $lines = [];
        foreach ([4, 3] as $qty) {
            $lines[] = DB::table('sales_order_detail')->insertGetId(['sales_order_head_id' => $order, 'barang_id' => $item, 'qty' => $qty]);
        }
        $delivery = DB::table('delivery_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'doc_no' => 'DO-POD', 'status' => 'post']);
        DB::table('delivery_detail')->insert(['delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => 7]);
        $load = DB::table('load_barang_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'delivery_head_id' => $delivery,
            'doc_no' => 'LOAD-POD', 'status' => 'loaded', 'gudang_id' => DB::table('gudang')->value('id')]);
        DB::table('load_barang_detail')->insert(['load_barang_head_id' => $load, 'delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => 7]);

        return [$order, $delivery, $load, $lines];
    }

    private function receiptPayload(int $delivery, int $load, array $quantities): array
    {
        return ['submission_key' => (string) Str::uuid(), 'delivery_head_id' => $delivery, 'load_barang_head_id' => $load,
            'received_at' => now('Asia/Jakarta')->subMinute()->format('Y-m-d\TH:i'), 'recipient' => 'Penerima Customer',
            'lines' => collect($quantities)->map(fn ($qty, $id) => ['sales_order_detail_id' => $id, 'qty' => $qty])->values()->all()];
    }

    public function test_expired_draft_soft_deletes_at_twelve_hours_and_releases_only_its_reservation_once(): void
    {
        (require database_path('migrations/2026_12_12_000001_create_user_activity_tables.php'))->up();
        $this->travelTo(now()->startOfSecond());
        [$order, $item, $warehouse] = $this->expiryFixture($this->palembang, now()->subHours(12));
        DB::table('sales_order_head')->where('id', $order)->update(['updated_at' => now()]);
        $customer = DB::table('sales_order_head')->where('id', $order)->value('customer_id');
        $otherOrder = DB::table('sales_order_head')->insertGetId(['cabang_id' => $this->palembang, 'customer_id' => $customer,
            'doc_no' => 'SO-EXP-OTHER-RESERVATION', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('sales_order_detail')->insert(['sales_order_head_id' => $otherOrder, 'barang_id' => $item, 'qty' => 20]);
        DB::table('stok_barang')->where('barang_id', $item)->update(['qty_available' => 70, 'qty_reserved' => 30]);
        DB::table('stok_kartu')->insert(['cabang_id' => $this->palembang, 'barang_id' => $item, 'gudang_id' => $warehouse,
            'trx_type' => 'sales_order', 'trx_id' => $otherOrder, 'doc_no' => 'EXP-OTHER', 'trx_at' => now(), 'qty_in' => 0, 'qty_out' => 20, 'balance' => 70]);
        request()->attributes->set(\App\Support\BranchData::REQUEST_ATTRIBUTE, $this->palembang);
        $service = app(\App\Support\ExpireSalesOrderDrafts::class);
        $this->assertSame(['expired' => 1, 'failed' => 0], $service->currentBranch());
        $this->assertNotNull(DB::table('sales_order_head')->where('id', $order)->value('deleted_at'));
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'draft']);
        $this->assertDatabaseHas('sales_order_detail', ['sales_order_head_id' => $order, 'qty' => 10]);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'gudang_id' => $warehouse, 'qty_available' => 80, 'qty_reserved' => 20]);
        $this->assertDatabaseMissing('stok_kartu', ['trx_type' => 'sales_order', 'trx_id' => $order]);
        $this->assertDatabaseHas('user_activity_logs', ['document_id' => $order, 'kind' => 'system', 'status' => 'expired', 'action' => 'Expired SO otomatis (Sistem, 12 jam)']);
        $this->assertSame(['expired' => 0, 'failed' => 0], $service->currentBranch());
        $this->assertDatabaseCount('user_activity_logs', 1);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 80, 'qty_reserved' => 20]);
        $this->assertDatabaseHas('stok_kartu', ['trx_type' => 'sales_order', 'trx_id' => $otherOrder, 'qty_out' => 20]);
    }

    public function test_cleanup_preserves_newer_drafts_non_draft_orders_and_any_linked_do(): void
    {
        $this->travelTo(now()->startOfSecond());
        [$fresh] = $this->expiryFixture($this->palembang, now()->subHours(12)->addSecond());
        $protected = [$fresh];
        foreach (['approved', 'post', 'pending', 'cancelled'] as $status) {
            [$id] = $this->expiryFixture($this->palembang, now()->subDays(2));
            DB::table('sales_order_head')->where('id', $id)->update(['status' => $status]);
            $protected[] = $id;
        }
        [$linked] = $this->expiryFixture($this->palembang, now()->subDays(2));
        DB::table('delivery_head')->insert(['sales_order_head_id' => $linked, 'cabang_id' => $this->palembang, 'doc_no' => 'DO-EXP-PROTECTED', 'status' => 'draft', 'deleted_at' => now()]);
        $protected[] = $linked;
        request()->attributes->set(\App\Support\BranchData::REQUEST_ATTRIBUTE, $this->palembang);
        $this->assertSame(['expired' => 0, 'failed' => 0], app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch());
        $this->assertSame(count($protected), DB::table('sales_order_head')->whereIn('id', $protected)->whereNull('deleted_at')->count());
    }

    public function test_expiry_command_dry_run_is_read_only_and_global_cleanup_restores_branch_context(): void
    {
        [$palembang, $palembangItem] = $this->expiryFixture($this->palembang, now()->subHours(13));
        [$jakarta, $jakartaItem] = $this->expiryFixture($this->jakarta, now()->subHours(13));
        request()->attributes->set(\App\Support\BranchData::REQUEST_ATTRIBUTE, $this->palembang);
        $this->artisan('sales-orders:expire-drafts', ['--dry-run' => true])->expectsOutput('Eligible drafts: 2; failed: 0')->assertSuccessful();
        $this->assertNull(DB::table('sales_order_head')->where('id', $palembang)->value('deleted_at'));
        $this->assertNull(DB::table('sales_order_head')->where('id', $jakarta)->value('deleted_at'));
        $service = app(\App\Support\ExpireSalesOrderDrafts::class);
        $this->assertSame(['expired' => 1, 'failed' => 0], $service->currentBranch());
        $this->assertNull(DB::table('sales_order_head')->where('id', $jakarta)->value('deleted_at'));
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $jakartaItem, 'qty_available' => 90, 'qty_reserved' => 10]);
        $this->assertSame(['expired' => 1, 'failed' => 0], $service->allBranches());
        $this->assertSame($this->palembang, \App\Support\BranchData::id());
        foreach ([$palembangItem, $jakartaItem] as $item) {
            $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 100, 'qty_reserved' => 0]);
        }
    }

    public function test_expiry_failure_rolls_back_stock_release_and_soft_delete_together(): void
    {
        [$order, $item] = $this->expiryFixture($this->palembang, now()->subHours(13));
        request()->attributes->set(\App\Support\BranchData::REQUEST_ATTRIBUTE, $this->palembang);
        DB::unprepared("CREATE TRIGGER reject_expiry BEFORE UPDATE ON sales_order_head WHEN NEW.deleted_at IS NOT NULL BEGIN SELECT RAISE(ABORT, 'test expiry rollback'); END");
        $this->assertSame(['expired' => 0, 'failed' => 1], app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch());
        $this->assertNull(DB::table('sales_order_head')->where('id', $order)->value('deleted_at'));
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 90, 'qty_reserved' => 10]);
        $this->assertDatabaseHas('stok_kartu', ['trx_type' => 'sales_order', 'trx_id' => $order, 'qty_out' => 10]);
        $this->assertSame($this->palembang, \App\Support\BranchData::id());
    }

    public function test_sales_order_requests_expire_stale_drafts_before_stock_validation_and_approval(): void
    {
        [$order, $item] = $this->expiryFixture($this->palembang, now()->subHours(13));
        $this->actingAs($this->account('Finance', $this->palembang));
        $this->post(route('sales-orders.bulk-status'), ['ids' => [$order], 'status' => 'approved'] + $this->statusCredentials())->assertSessionHasErrors('ids.0');
        $this->assertNotNull(DB::table('sales_order_head')->where('id', $order)->value('deleted_at'));
        $this->assertDatabaseHas('sales_order_head', ['id' => $order, 'status' => 'draft']);
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 100, 'qty_reserved' => 0]);
        $this->get(route('sales-orders.edit', $order))->assertNotFound();
        $this->get(route('sales-orders.create'))->assertOk()->assertViewHas('availableStock', [$item => 100.0]);
    }

    private function expiryFixture(int $branchId, $createdAt): array
    {
        $suffix = Str::upper(Str::random(10));
        $customer = DB::table('customer')->insertGetId(['cabang_id' => $branchId, 'kode' => 'EC-'.$suffix, 'nama' => 'Customer Expiry']);
        $item = DB::table('barang')->insertGetId(['cabang_id' => $branchId, 'sku' => 'EI-'.$suffix, 'nama' => 'Barang Expiry', 'isi1' => 1]);
        $warehouse = DB::table('gudang')->where('kode', 'GDG-M01')->value('id')
            ?? DB::table('gudang')->insertGetId(['kode' => 'GDG-M01', 'nama' => 'Master 01', 'cabang_id' => $this->palembang]);
        if ($branchId !== $this->palembang) {
            DB::table('gudang_cabang')->insertOrIgnore(['gudang_id' => $warehouse, 'cabang_id' => $branchId]);
        }
        $owner = $this->account('Salesman', $branchId);
        $order = DB::table('sales_order_head')->insertGetId(['cabang_id' => $branchId, 'customer_id' => $customer,
            'doc_no' => 'SO-EXP-'.$suffix, 'status' => 'draft', 'created_by' => $owner->id, 'created_at' => $createdAt, 'updated_at' => $createdAt]);
        DB::table('sales_order_detail')->insert(['sales_order_head_id' => $order, 'barang_id' => $item, 'qty' => 10]);
        DB::table('stok_barang')->insert(['cabang_id' => $branchId, 'barang_id' => $item, 'gudang_id' => $warehouse, 'qty_available' => 90, 'qty_reserved' => 10]);
        DB::table('stok_kartu')->insert(['cabang_id' => $branchId, 'barang_id' => $item, 'gudang_id' => $warehouse,
            'trx_type' => 'sales_order', 'trx_id' => $order, 'doc_no' => 'EXP-'.$suffix, 'trx_at' => $createdAt, 'qty_in' => 0, 'qty_out' => 10, 'balance' => 90]);

        return [$order, $item, $warehouse];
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

    public function test_dashboard_analytics_totals_use_posted_documents_without_detail_duplication_or_other_branches(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $current = $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
        $this->dashboardFixture($this->palembang, '2026-11-10 08:00:00');
        $this->dashboardFixture($this->jakarta, '2026-12-10 08:00:00');
        foreach (['draft', 'cancelled', 'deleted'] as $status) {
            $ignored = $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
            foreach (['penjualan_head', 'pembelian_head', 'load_barang_head'] as $table) {
                DB::table($table)->where('id', $ignored[$table])->update($status === 'deleted' ? ['deleted_at' => now()] : ['status' => $status]);
            }
        }
        $response = $this->actingAs($this->account('Admin', $this->palembang))->get(route('dashboard'));
        $response->assertOk()->assertSee('Dashboard Analytics')->assertSee('Grafik garis penjualan dan pembelian')->assertSee('Pie chart komposisi');
        $data = $response->viewData('analytics');
        $this->assertEquals(1000.25, $data['cards']['sales']['amount']);
        $this->assertSame(1, $data['cards']['sales']['count']);
        $this->assertEquals(1000.25, $data['cards']['sales']['previous']);
        $this->assertEquals(400.10, $data['cards']['purchases']['amount']);
        $this->assertSame(1, $data['cards']['loads']['count']);
        $this->assertSame(1, $data['cards']['loads']['previous']);
        $this->assertCount(15, $data['trend']);
        $this->assertEquals(1000.25, $data['trend'][9]['sales']);
        $this->assertEquals(0, $data['trend'][8]['sales']);
        $this->assertSame(3, array_sum(array_column($data['composition'], 'count')));
        $this->assertSame(3, DB::table('penjualan_detail')->where('penjualan_head_id', $current['penjualan_head'])->count());
        $this->assertEquals(1000.25, array_sum(array_column($data['trend'], 'sales')));
    }

    public function test_dashboard_balances_are_current_unpaid_ledger_amounts_and_all_joins_are_branch_scoped(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15));
        $local = $this->dashboardFixture($this->palembang, '2026-10-10 08:00:00');
        $other = $this->dashboardFixture($this->jakarta, '2026-10-10 08:00:00');
        foreach ([
            ['piutang_customer', 'customer_id', 'sales_invoice_head_id', 'sales_invoice_head'],
            ['hutang_supplier', 'supplier_id', 'pembelian_invoice_head_id', 'pembelian_invoice_head'],
        ] as [$table, $party, $invoiceKey, $invoiceTable]) {
            $row = ['cabang_id' => $this->palembang, $party => $local[$party], $invoiceKey => $local[$invoiceTable], 'amount' => 1000.25, 'paid_amount' => 250, 'created_at' => '2026-10-10 08:00:00'];
            DB::table($table)->insert($row);
            DB::table($table)->insert(array_replace($row, ['paid_amount' => 1200])); // Overpayment cannot reduce other open balances.
            DB::table($table)->insert(array_replace($row, ['paid_amount' => 1000.25]));
            DB::table($table)->insert(array_replace($row, ['cabang_id' => $this->jakarta, $party => $other[$party], $invoiceKey => $other[$invoiceTable]]));
            DB::table($table)->insert(array_replace($row, [$party => $other[$party]])); // Forged cross-branch party.
            DB::table($table)->insert(array_replace($row, [$invoiceKey => $other[$invoiceTable]])); // Forged cross-branch invoice.
            DB::table($table)->insert(array_replace($row, [$invoiceKey => null, 'amount' => 100, 'paid_amount' => 25])); // Opening balance without invoice.
        }
        $this->actingAs($this->account('Finance', $this->palembang));
        foreach (['piutang', 'hutang'] as $tab) {
            $response = $this->get(route('dashboard', ['period' => 'mtd', 'tab' => $tab]));
            $response->assertOk()->assertSee('semua periode')->assertSee('Rp 750,25')->assertSee('Tanpa referensi invoice');
            $summary = $response->viewData('analytics')['cards'][$tab];
            $this->assertEquals(825.25, $summary['amount']);
            $this->assertSame(2, $summary['count']);
            $this->assertSame(2, $response->viewData('balances')->total());
            $this->assertEquals(0, $response->viewData('analytics')['cards']['sales']['amount']);
            $this->get(route('dashboard', ['tab' => $tab, 'q' => 'Tidak ditemukan']))->assertOk()->assertSee('Tidak ada saldo '.$tab);
        }
        DB::table('sales_invoice_head')->where('id', $local['sales_invoice_head'])->update(['deleted_at' => now()]);
        $response = $this->get(route('dashboard', ['tab' => 'piutang']));
        $this->assertEquals(75, $response->viewData('analytics')['cards']['piutang']['amount']);
    }

    public function test_dashboard_keeps_financial_data_out_of_operational_roles_and_preserves_mobile_redirects(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15));
        $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
        foreach (['Admin', 'Power Admin', 'Finance'] as $role) {
            $response = $this->actingAs($this->account($role, $this->palembang))->get(route('dashboard'));
            $response->assertOk()->assertSee('Tren Penjualan')->assertSee('Piutang');
            $this->assertArrayHasKey('sales', $response->viewData('analytics')['cards']);
            if ($role === 'Finance') {
                $this->assertArrayNotHasKey('loads', $response->viewData('analytics')['cards']);
            }
        }
        foreach (['Operations', 'Warehouse'] as $role) {
            $response = $this->actingAs($this->account($role, $this->palembang))->get(route('dashboard'));
            $response->assertOk()->assertDontSee('Tren Penjualan')->assertDontSee('Rp 1.000,25')->assertDontSee('Tagihan dikurangi pembayaran');
            $this->assertSame(['loads'], array_keys($response->viewData('analytics')['cards']));
            $this->get(route('dashboard', ['tab' => 'piutang']))->assertSessionHasErrors('tab');
            $this->get(route('dashboard', ['jenis' => 'penjualan_head']))->assertSessionHasErrors('jenis');
        }
        $response = $this->actingAs($this->account('User', $this->palembang))->get(route('dashboard'));
        $response->assertOk()->assertSee('Belum ada modul transaksi');
        $this->assertSame([], $response->viewData('analytics')['cards']);
        foreach (['Salesman', 'Driver'] as $role) {
            $this->actingAs($this->account($role, $this->palembang))->get(route('dashboard'))->assertRedirect(route('mobile.dashboard'));
        }
        $this->actingAs($this->account('Admin', null))->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_period_filters_chart_buckets_and_validates_invalid_input(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1));
        $actor = $this->account('Admin', $this->palembang);
        $this->actingAs($actor);
        $this->dashboardFixture($this->palembang, '2026-12-01 00:00:00');
        $this->dashboardFixture($this->palembang, '2026-12-01 23:59:59');
        $this->dashboardFixture($this->palembang, '2026-12-02 00:00:00');
        $response = $this->get(route('dashboard'));
        $response->assertOk()->assertSee('YOY')->assertSee('Last 1 Month')->assertSee('MOM')->assertSee('MTD')->assertDontSee('type="date"', false);
        $this->assertSame('mtd', $response->viewData('selectedPeriod'));
        $data = $response->viewData('analytics');
        $this->assertSame(2, $data['cards']['sales']['count']);
        $this->assertEquals(2000.50, $data['cards']['sales']['amount']);
        $this->assertCount(1, $data['trend']);
        $response = $this->get(route('dashboard', ['period' => 'yoy']));
        $response->assertOk();
        $this->assertTrue($response->viewData('analytics')['monthly']);
        $this->assertCount(12, $response->viewData('analytics')['trend']);
        $this->assertEquals(2000.50, $response->viewData('analytics')['trend'][11]['sales']);
        $response = $this->get(route('dashboard', ['period' => 'mtd', 'start' => '2025-01-01', 'end' => '2027-12-31']));
        $this->assertSame('2026-12-01', $response->viewData('start')->toDateString());
        $this->assertSame('2026-12-01', $response->viewData('end')->toDateString());
        foreach ([
            ['period' => 'unknown'], ['period' => ['mtd']], ['period' => 123],
            ['q' => ['x']], ['q' => str_repeat('x', 101)], ['jenis' => 'unknown'], ['tab' => 'unknown'],
        ] as $filters) {
            $this->get(route('dashboard', $filters))->assertRedirect()->assertSessionHasErrors();
        }
    }

    public function test_dashboard_preset_comparisons_use_exact_ranges_including_year_and_leap_boundaries(): void
    {
        $this->actingAs($this->account('Admin', $this->palembang));
        foreach ([
            ['2026-12-15', 'yoy', '2026-01-01', '2026-12-15', '2025-01-01', '2025-12-15'],
            ['2026-12-15', 'last_month', '2026-11-16', '2026-12-15', '2026-10-17', '2026-11-15'],
            ['2026-12-15', 'mom', '2026-11-01', '2026-11-30', '2026-10-01', '2026-10-31'],
            ['2026-12-15', 'mtd', '2026-12-01', '2026-12-15', '2026-11-01', '2026-11-15'],
            ['2026-01-01', 'mom', '2025-12-01', '2025-12-31', '2025-11-01', '2025-11-30'],
            ['2026-03-31', 'mtd', '2026-03-01', '2026-03-31', '2026-02-01', '2026-02-28'],
            ['2024-03-31', 'mtd', '2024-03-01', '2024-03-31', '2024-02-01', '2024-02-29'],
            ['2024-02-29', 'yoy', '2024-01-01', '2024-02-29', '2023-01-01', '2023-02-28'],
        ] as [$today, $period, $start, $end, $previousStart, $previousEnd]) {
            $this->travelTo(\Carbon\Carbon::parse($today)->setTime(12, 0));
            $response = $this->get(route('dashboard', ['period' => $period]));
            $response->assertOk();
            foreach (compact('start', 'end', 'previousStart', 'previousEnd') as $key => $date) {
                $this->assertSame($date, $response->viewData($key)->toDateString(), $period.' '.$today.' '.$key);
            }
            $this->assertSame('00:00:00', $response->viewData('start')->format('H:i:s'));
            $this->assertSame('23:59:59', $response->viewData('end')->format('H:i:s'));
        }
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
        $this->dashboardFixture($this->palembang, '2025-12-10 08:00:00');
        $this->dashboardFixture($this->palembang, '2025-12-20 08:00:00'); // Outside the YOY comparison cutoff.
        $response = $this->get(route('dashboard', ['period' => 'yoy']));
        $cards = $response->viewData('analytics')['cards'];
        $this->assertEquals(1000.25, $cards['sales']['amount']);
        $this->assertEquals(1000.25, $cards['sales']['previous']);
        $this->assertEquals(400.10, $cards['purchases']['previous']);
        $this->assertSame(1, $cards['loads']['previous']);
        $response = $this->get(route('dashboard', ['period' => 'mom', 'tab' => 'piutang']));
        $response->assertSee('name="period" value="mom"', false)
            ->assertSee('period=mom', false)->assertDontSee('name="start"', false)->assertDontSee('name="end"', false);
    }

    public function test_dashboard_activity_search_pagination_and_escaping_keep_existing_table_flow(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15));
        $this->actingAs($this->account('Admin', $this->palembang));
        $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
        $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
        $target = $this->dashboardFixture($this->palembang, '2026-12-10 08:00:00');
        $foreign = $this->dashboardFixture($this->jakarta, '2026-12-10 08:00:00');
        DB::table('penjualan_head')->where('id', $target['penjualan_head'])->update(['doc_no' => '<script>alert(1)</script>']);
        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $this->assertSame(15, $response->viewData('activity')->total());
        $this->assertCount(10, $response->viewData('activity'));
        $response = $this->get(route('dashboard', ['q' => '<script>']));
        $response->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->assertSame(1, $response->viewData('activity')->total());
        $response = $this->get(route('dashboard', ['jenis' => 'penjualan_head']));
        $this->assertSame(3, $response->viewData('activity')->total());
        $foreignDoc = DB::table('penjualan_head')->where('id', $foreign['penjualan_head'])->value('doc_no');
        $this->assertSame(0, $this->get(route('dashboard', ['q' => $foreignDoc]))->viewData('activity')->total());
        $this->assertEquals(3000.75, $response->viewData('analytics')['cards']['sales']['amount']);
    }

    public function test_dashboard_empty_data_has_zero_balances_no_fake_charts_and_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->travelTo(now()->setDate(2026, 12, 15));
        $this->actingAs($this->account('Admin', $this->palembang));
        $response = $this->get(route('dashboard'));
        $response->assertOk()->assertSee('Belum ada nilai penjualan/pembelian')->assertSee('Belum ada dokumen selesai');
        foreach ($response->viewData('analytics')['cards'] as $card) {
            $this->assertEquals(0, $card['amount']);
        }
        $this->assertSame(0, $response->viewData('activity')->total());
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        auth()->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->get(route('dashboard'))->assertRedirect(route('twofactor.setup'));
    }

    private function dashboardFixture(int $branchId, string $date): array
    {
        $code = Str::upper(Str::random(8));
        $common = ['cabang_id' => $branchId, 'created_at' => $date, 'updated_at' => $date];
        $customer = DB::table('customer')->insertGetId($common + ['kode' => $code, 'nama' => 'Customer '.$code]);
        $supplier = DB::table('supplier')->insertGetId($common + ['kode' => $code, 'nama' => 'Supplier '.$code]);
        $item = DB::table('barang')->insertGetId($common + ['sku' => $code, 'Kdbrg' => $code, 'nama' => 'Barang '.$code]);
        $warehouse = DB::table('gudang')->insertGetId($common + ['kode' => $code, 'nama' => 'Gudang '.$code]);
        $order = DB::table('sales_order_head')->insertGetId($common + ['doc_no' => 'SO-'.$code, 'customer_id' => $customer]);
        $purchaseInvoice = DB::table('pembelian_invoice_head')->insertGetId($common + ['doc_no' => 'PI-'.$code, 'supplier_id' => $supplier]);
        $salesInvoice = DB::table('sales_invoice_head')->insertGetId($common + ['doc_no' => 'SI-'.$code, 'customer_id' => $customer]);
        $load = DB::table('load_barang_head')->insertGetId($common + ['doc_no' => 'LB-'.$code, 'sales_order_head_id' => $order, 'gudang_id' => $warehouse, 'status' => 'loaded']);
        $purchase = DB::table('pembelian_head')->insertGetId($common + ['doc_no' => 'PB-'.$code, 'supplier_id' => $supplier, 'purchase_invoice_head_id' => $purchaseInvoice, 'status' => 'post']);
        $sale = DB::table('penjualan_head')->insertGetId($common + ['doc_no' => 'PJ-'.$code, 'customer_id' => $customer, 'sales_invoice_head_id' => $salesInvoice, 'status' => 'post']);
        foreach ([400, 600, 0.25] as $amount) {
            DB::table('penjualan_detail')->insert(['penjualan_head_id' => $sale, 'barang_id' => $item, 'total' => $amount]);
        }
        foreach ([200, 200.10] as $amount) {
            DB::table('pembelian_detail')->insert(['pembelian_head_id' => $purchase, 'barang_id' => $item, 'total' => $amount]);
        }
        // Invoice value is deliberately different: final notes, not invoices/orders, are the revenue/cost source.
        DB::table('sales_invoice_detail')->insert(['sales_invoice_head_id' => $salesInvoice, 'barang_id' => $item, 'total' => 999999]);
        $result = ['customer_id' => $customer, 'supplier_id' => $supplier, 'penjualan_head' => $sale, 'pembelian_head' => $purchase, 'load_barang_head' => $load, 'sales_invoice_head' => $salesInvoice, 'pembelian_invoice_head' => $purchaseInvoice];
        foreach (array_diff_key($result, array_flip(['customer_id', 'supplier_id'])) as $table => $id) {
            DB::table('transaksi_cabang')->insert(['cabang_id' => $branchId, 'jenis' => $table, 'dokumen_id' => $id, 'created_at' => $date]);
        }

        return $result;
    }

    public function test_invoice_drafts_share_the_load_quota_and_duplicate_submission_is_rejected(): void
    {
        $fixture = $this->invoiceCapacityFixture();
        $this->actingAs($this->account('Finance', $this->palembang));
        $invoice = $this->createCapacityInvoice($fixture['payload']);
        $this->post(route('sales-invoices.store'), $fixture['payload'])->assertSessionHasErrors('details');
        $this->assertSame(1, DB::table('sales_invoice_head')->count());
        $this->assertSame(1, DB::table('sales_invoice_detail')->count());
        $this->assertSame(0, DB::table('stok_kartu')->count());
        $this->assertDatabaseHas('sales_invoice_head', ['id' => $invoice, 'payment_status' => 'draft']);
        $this->assertDatabaseHas('stok_barang', ['gudang_id' => $fixture['warehouse'], 'qty_available' => 10]);
        $this->actingAs($this->account('Finance', $this->jakarta))->post(route('sales-invoices.store'), $fixture['payload'])->assertSessionHasErrors('load_barang_head_id');
        $this->actingAs($this->account('Warehouse', $this->palembang))->post(route('sales-invoices.store'), $fixture['payload'])->assertForbidden();
    }

    public function test_partial_invoices_exclude_themselves_on_edit_and_cancel_or_delete_releases_quota(): void
    {
        $fixture = $this->invoiceCapacityFixture();
        $this->actingAs($this->account('Finance', $this->palembang));
        $payload = $fixture['payload'];
        $payload['details'][0]['qty'] = 6;
        $first = $this->createCapacityInvoice($payload);
        $payload['details'][0]['qty'] = 4;
        $second = $this->createCapacityInvoice($payload);
        $payload['details'][0]['qty'] = 6;
        $this->put(route('sales-invoices.update', $first), $payload)->assertSessionHasNoErrors();
        $payload['details'][0]['qty'] = 7;
        $this->put(route('sales-invoices.update', $first), $payload)->assertSessionHasErrors('details');
        $this->assertDatabaseHas('sales_invoice_detail', ['sales_invoice_head_id' => $first, 'qty' => 6]);
        $this->post(route('sales-invoices.bulk-status'), ['ids' => [$first], 'payment_status' => 'cancelled'])->assertSessionHasNoErrors();
        $payload['details'][0]['qty'] = 6;
        $this->createCapacityInvoice($payload);
        $this->post(route('sales-invoices.bulk-status'), ['ids' => [$first], 'payment_status' => 'draft'])->assertSessionHasErrors('details');
        $this->assertDatabaseHas('sales_invoice_head', ['id' => $first, 'payment_status' => 'cancelled']);
        $this->delete(route('sales-invoices.destroy', $second))->assertSessionHasNoErrors();
        $payload['details'][0]['qty'] = 4;
        $this->createCapacityInvoice($payload);
        $payload['details'][0]['qty'] = 0.01;
        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasErrors('details');
        $this->assertEquals(10, DB::table('sales_invoice_detail')->join('sales_invoice_head as head', 'head.id', '=', 'sales_invoice_detail.sales_invoice_head_id')
            ->whereNull('head.deleted_at')->where('head.payment_status', '!=', 'cancelled')->sum('qty'));
    }

    public function test_moving_draft_invoice_checks_destination_quota_and_releases_original_load(): void
    {
        $original = $this->invoiceCapacityFixture();
        $destination = $this->invoiceCapacityFixture();
        $this->actingAs($this->account('Finance', $this->palembang));
        $payload = $original['payload'];
        $payload['details'][0]['qty'] = 6;
        $invoice = $this->createCapacityInvoice($payload);
        $payload = $destination['payload'];
        $payload['details'][0]['qty'] = 4;
        $this->createCapacityInvoice($payload);
        $payload['details'][0]['qty'] = 7;
        $this->put(route('sales-invoices.update', $invoice), $payload)->assertSessionHasErrors('details');
        $this->assertDatabaseHas('sales_invoice_head', ['id' => $invoice, 'load_barang_head_id' => $original['load']]);
        $this->assertDatabaseHas('sales_invoice_detail', ['sales_invoice_head_id' => $invoice, 'sales_order_detail_id' => $original['source'], 'qty' => 6]);
        $payload['details'][0]['qty'] = 6;
        $this->put(route('sales-invoices.update', $invoice), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales_invoice_head', ['id' => $invoice, 'load_barang_head_id' => $destination['load']]);
        $this->createCapacityInvoice($original['payload']);
        $payload['details'][0]['qty'] = 0.01;
        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasErrors('details');
    }

    public function test_invoice_quota_combines_same_sku_across_different_price_lines(): void
    {
        $fixture = $this->invoiceCapacityFixture();
        DB::table('sales_order_detail')->where('id', $fixture['source'])->update(['qty' => 6]);
        $order = DB::table('sales_order_detail')->where('id', $fixture['source'])->value('sales_order_head_id');
        $otherLine = DB::table('sales_order_detail')->insertGetId(['sales_order_head_id' => $order, 'barang_id' => $fixture['item'], 'qty' => 6, 'unit_price' => 200, 'dpp' => 1200]);
        $this->actingAs($this->account('Finance', $this->palembang));
        $payload = $fixture['payload'];
        $payload['details'][0]['qty'] = 6;
        $this->createCapacityInvoice($payload);
        $payload['details'][0]['sales_order_detail_id'] = $otherLine;
        $payload['details'][0]['qty'] = 5;
        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasErrors('details');
        $payload['details'][0]['qty'] = 4;
        $this->createCapacityInvoice($payload);
        $this->assertEquals(10, DB::table('sales_invoice_detail')->sum('qty'));
        $this->assertEquals(1400, DB::table('sales_invoice_detail')->sum('dpp'));
    }

    public function test_invoice_issue_with_insufficient_loading_stock_rolls_back_and_retry_is_idempotent(): void
    {
        $fixture = $this->invoiceCapacityFixture();
        $this->actingAs($this->account('Finance', $this->palembang));
        $payload = $fixture['payload'];
        $payload['details'][0]['qty'] = 6;
        $invoice = $this->createCapacityInvoice($payload);
        DB::table('stok_barang')->where('gudang_id', $fixture['warehouse'])->update(['qty_available' => 4]);
        $status = ['ids' => [$invoice], 'payment_status' => 'partial_paid'];
        $this->post(route('sales-invoices.bulk-status'), $status + $this->statusCredentials())->assertSessionHasErrors('details');
        $this->assertDatabaseHas('sales_invoice_head', ['id' => $invoice, 'payment_status' => 'draft']);
        $this->assertDatabaseHas('stok_barang', ['gudang_id' => $fixture['warehouse'], 'qty_available' => 4]);
        $this->assertSame(0, DB::table('stok_kartu')->count());
        $this->assertSame(0, DB::table('penjualan_head')->count());
        DB::table('stok_barang')->where('gudang_id', $fixture['warehouse'])->update(['qty_available' => 6]);
        $this->post(route('sales-invoices.bulk-status'), $status + $this->statusCredentials())->assertSessionHasNoErrors();
        $this->post(route('sales-invoices.bulk-status'), $status + $this->statusCredentials())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stok_barang', ['gudang_id' => $fixture['warehouse'], 'qty_available' => 0]);
        $this->assertEquals(6, DB::table('stok_kartu')->where('trx_type', 'sales_invoice')->sum('qty_out'));
        $this->assertSame(1, DB::table('penjualan_head')->count());
    }

    public function test_legacy_overbooked_invoices_cannot_be_reactivated_in_bulk(): void
    {
        $fixture = $this->invoiceCapacityFixture();
        $ids = [];
        foreach ([1, 2] as $number) {
            $ids[] = $invoice = DB::table('sales_invoice_head')->insertGetId([
                'cabang_id' => $this->palembang, 'load_barang_head_id' => $fixture['load'], 'customer_id' => $fixture['customer'], 'doc_no' => 'LEGACY-'.$number, 'payment_status' => 'cancelled',
            ]);
            DB::table('sales_invoice_detail')->insert(['sales_invoice_head_id' => $invoice, 'sales_order_detail_id' => $fixture['source'], 'barang_id' => $fixture['item'], 'qty' => 6, 'unit_price' => 100]);
        }
        $this->actingAs($this->account('Finance', $this->palembang));
        $this->post(route('sales-invoices.bulk-status'), ['ids' => $ids, 'payment_status' => 'partial_paid'] + $this->statusCredentials())->assertSessionHasErrors('details');
        $this->assertSame(2, DB::table('sales_invoice_head')->where('payment_status', 'cancelled')->count());
        $this->assertSame(0, DB::table('stok_kartu')->count());
        $this->assertSame(0, DB::table('penjualan_head')->count());
        $this->assertDatabaseHas('stok_barang', ['gudang_id' => $fixture['warehouse'], 'qty_available' => 10]);
        $this->post(route('sales-invoices.bulk-status'), ['ids' => [$ids[0]], 'payment_status' => 'draft'])->assertSessionHasNoErrors();
        $this->post(route('sales-invoices.bulk-status'), ['ids' => [$ids[1]], 'payment_status' => 'unpaid'])->assertSessionHasErrors('details');
    }

    public function test_so_cannot_use_stock_reserved_by_another_order_even_when_form_was_open_earlier(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $group = DB::table('group_customer')->insertGetId($branch + ['kode' => 'STOCK', 'nama' => 'Stock']);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'SO-GUARD', 'nama' => 'Customer', 'group_customer_id' => $group]);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'SO-GUARD', 'nama' => 'Produk Guard', 'isi1' => 1]);
        DB::table('harga_jual')->insert($branch + ['barang_id' => $item, 'gorup_customer_id' => $group, 'harga' => 100]);
        $this->addSalesStock($item, 10);
        $this->actingAs($this->account('Finance', $this->palembang));
        $this->get(route('sales-orders.create'))->assertViewHas('availableStock', [$item => 10.0]);
        $payload = ['customer_id' => $customer, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 8, 'dpp' => 0]]];
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $payload['details'][0]['qty'] = 3;
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->assertSame(1, DB::table('sales_order_head')->count());
        $this->assertSame(1, DB::table('sales_order_detail')->count());
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 2, 'qty_reserved' => 8]);
        $payload['details'][0]['qty'] = 2;
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 0, 'qty_reserved' => 10]);
        $payload['details'][0]['qty'] = 0.01;
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->assertSame(2, DB::table('sales_order_head')->count());
    }

    public function test_so_rolls_back_when_stock_drops_after_initial_validation(): void
    {
        $branch = ['cabang_id' => $this->palembang];
        $group = DB::table('group_customer')->insertGetId($branch + ['kode' => 'RACE', 'nama' => 'Race']);
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => 'RACE', 'nama' => 'Customer', 'group_customer_id' => $group]);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => 'RACE', 'nama' => 'Produk', 'isi1' => 1]);
        DB::table('harga_jual')->insert($branch + ['barang_id' => $item, 'gorup_customer_id' => $group, 'harga' => 100]);
        $this->addSalesStock($item, 10);
        DB::unprepared('CREATE TRIGGER consume_test_stock BEFORE INSERT ON sales_order_head BEGIN UPDATE stok_barang SET qty_available = 2; END');
        $this->actingAs($this->account('Finance', $this->palembang))->post(route('sales-orders.store'), [
            'customer_id' => $customer, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 8, 'dpp' => 0]],
        ])->assertSessionHasErrors('details');
        $this->assertSame(0, DB::table('sales_order_head')->count());
        $this->assertSame(0, DB::table('sales_order_detail')->count());
        $this->assertSame(0, DB::table('stok_kartu')->count());
        $this->assertDatabaseHas('stok_barang', ['barang_id' => $item, 'qty_available' => 10, 'qty_reserved' => 0]);
    }

    private function invoiceCapacityFixture(): array
    {
        $branch = ['cabang_id' => $this->palembang];
        $code = Str::upper(Str::random(8));
        $customer = DB::table('customer')->insertGetId($branch + ['kode' => $code, 'nama' => 'Customer '.$code]);
        $item = DB::table('barang')->insertGetId($branch + ['sku' => $code, 'nama' => 'Barang '.$code]);
        $warehouse = DB::table('gudang')->insertGetId($branch + ['kode' => 'GDG-LD'.$code, 'nama' => 'Loading '.$code]);
        $order = DB::table('sales_order_head')->insertGetId($branch + ['customer_id' => $customer, 'doc_no' => 'SO-'.$code, 'status' => 'post']);
        $source = DB::table('sales_order_detail')->insertGetId(['sales_order_head_id' => $order, 'barang_id' => $item, 'qty' => 10, 'unit_price' => 100, 'dpp' => 1000]);
        $delivery = DB::table('delivery_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'doc_no' => 'DO-'.$code, 'status' => 'post']);
        $load = DB::table('load_barang_head')->insertGetId($branch + ['sales_order_head_id' => $order, 'delivery_head_id' => $delivery, 'gudang_id' => $warehouse, 'doc_no' => 'LD-'.$code, 'status' => 'loaded']);
        DB::table('load_barang_do')->insert(['load_barang_head_id' => $load, 'delivery_head_id' => $delivery]);
        DB::table('load_barang_detail')->insert(['load_barang_head_id' => $load, 'delivery_head_id' => $delivery, 'barang_id' => $item, 'qty' => 10]);
        DB::table('stok_barang')->insert($branch + ['barang_id' => $item, 'gudang_id' => $warehouse, 'qty_available' => 10]);
        $payload = ['customer_id' => $customer, 'load_barang_head_id' => $load, 'payment_status' => 'draft', 'details' => [['sales_order_detail_id' => $source, 'barang_id' => $item, 'qty' => 10]]];

        return compact('customer', 'item', 'warehouse', 'source', 'load', 'payload');
    }

    private function createCapacityInvoice(array $payload): int
    {
        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('sales-invoices.index'));

        return DB::table('sales_invoice_head')->where('load_barang_head_id', $payload['load_barang_head_id'])->max('id');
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
