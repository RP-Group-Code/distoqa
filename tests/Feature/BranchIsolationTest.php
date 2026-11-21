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
        $this->assertDatabaseHas('delivery_head', ['sales_order_head_id' => $orderIds[$this->palembang], 'cabang_id' => $this->palembang, 'created_by' => $operator->id]);
        $this->get(route('stocks.index'))->assertOk()->assertSee('Produk Palembang')->assertDontSee('Produk Jakarta');
        $otherStock = DB::table('stok_barang')->where('cabang_id', $this->jakarta)->value('id');
        $this->get(route('stocks.edit', $otherStock))->assertNotFound();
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
