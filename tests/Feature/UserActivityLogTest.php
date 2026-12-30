<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserActivitySession;
use App\Support\UserActivityRecorder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserActivityLogTest extends TestCase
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
        (require database_path('migrations/2026_12_12_000001_create_user_activity_tables.php'))->up();
        config(['session.lifetime' => 5]);
        $this->withoutMiddleware(EnsureTwoFactorEnabled::class);
        $this->withoutVite();
    }

    public function test_profile_changes_require_branch_admin_review_and_preserve_current_data(): void
    {
        (require database_path('migrations/2026_12_29_000001_create_employee_profile_changes_table.php'))->up();
        $user = $this->account('Salesman');
        $position = DB::table('jabatan')->insertGetId(['kode' => 'PROFILE', 'nama' => 'Sales', 'status' => 'active']);
        $employee = DB::table('pegawai')->insertGetId(['nip' => 'PROFILE-1', 'nama' => 'Nama Lama', 'user_id' => $user->id, 'jabatan_id' => $position, 'cabang_id' => $this->palembang, 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        $this->actingAs($user)->post(route('profile-changes.store'), ['field' => 'nama', 'value' => 'Nama Baru'])->assertSessionHasNoErrors();
        $change = DB::table('employee_profile_changes')->first();
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'nama' => 'Nama Lama']);
        $this->assertSame('pending', $change->status);
        $this->get(route('mobile.profile'))->assertOk()->assertSee('Pending:')->assertSee('Nama Baru');
        $this->post(route('profile-changes.store'), ['field' => 'nama', 'value' => 'Nama Lain'])->assertSessionHasErrors('value');
        $this->post(route('profile-changes.store'), ['field' => 'salary', 'value' => '999'])->assertSessionHasErrors('field');
        $this->post(route('human-capital.profile-changes.review', $change->id), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->account('Admin', $this->jakarta))->post(route('human-capital.profile-changes.review', $change->id), ['decision' => 'approved'])->assertNotFound();
        $this->actingAs($this->account('Admin'))->get(route('human-capital.profile-changes.index'))->assertOk()->assertSee('Nama Lama')->assertSee('Nama Baru');
        $this->post(route('human-capital.profile-changes.review', $change->id), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'nama' => 'Nama Baru']);
        $this->assertDatabaseHas('employee_profile_changes', ['id' => $change->id, 'status' => 'approved']);
        $this->post(route('human-capital.profile-changes.review', $change->id), ['decision' => 'approved'])->assertStatus(409);
        $this->actingAs($user)->post(route('profile-changes.store'), ['field' => 'nama', 'value' => 'Nama Ketiga'])->assertSessionHasNoErrors();
        $next = DB::table('employee_profile_changes')->latest('id')->first();
        DB::table('pegawai')->where('id', $employee)->update(['nama' => 'Nama Oleh HC']);
        $this->actingAs($this->account('Admin'))->post(route('human-capital.profile-changes.review', $next->id), ['decision' => 'approved'])->assertSessionHasErrors('decision');
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'nama' => 'Nama Oleh HC']);
        $this->actingAs($this->account('Admin'))->post(route('human-capital.profile-changes.review', $next->id), ['decision' => 'rejected'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'nama' => 'Nama Oleh HC']);
        $this->assertDatabaseHas('employee_profile_changes', ['id' => $next->id, 'status' => 'rejected']);
    }

    public function test_profile_approval_list_groups_searches_and_filters_within_authorized_branch(): void
    {
        (require database_path('migrations/2026_12_29_000001_create_employee_profile_changes_table.php'))->up();
        $user = $this->account('Salesman');
        $otherUser = $this->account('Salesman', $this->jakarta);
        $source = DB::table('jabatan')->insertGetId(['kode' => 'MSS-TEST', 'nama' => 'Sales', 'status' => 'active', 'cabang_id' => $this->palembang]);
        $employee = DB::table('pegawai')->insertGetId(['nip' => 'MSS-001', 'nama' => 'MSS Andi', 'user_id' => $user->id, 'jabatan_id' => $source, 'cabang_id' => $this->palembang, 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        $other = DB::table('pegawai')->insertGetId(['nip' => 'MSS-002', 'nama' => 'MSS Cabang Lain', 'user_id' => $otherUser->id, 'jabatan_id' => $source, 'cabang_id' => $this->jakarta, 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        foreach ([[$employee, $user->id, $this->palembang, 'pending'], [$employee, $user->id, $this->palembang, 'approved'], [$other, $otherUser->id, $this->jakarta, 'pending']] as [$employeeId, $userId, $branchId, $status]) {
            DB::table('employee_profile_changes')->insert(['employee_id' => $employeeId, 'user_id' => $userId, 'cabang_id' => $branchId, 'field' => 'alamat', 'old_value' => 'Lama', 'new_value' => 'Baru', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->actingAs($this->account('Admin'));
        $response = $this->get(route('human-capital.profile-changes.index', ['q' => 'MSS-001']))->assertOk()->assertSee('MSS Andi')->assertDontSee('MSS Cabang Lain');
        $this->assertSame(1, $response->viewData('employees')->total());
        $this->assertCount(2, $response->viewData('changesByEmployee')->get($employee));
        $this->assertEquals(1, $response->viewData('employees')->first()->pending_count);
        $response = $this->get(route('human-capital.profile-changes.index', ['q' => 'Andi', 'status' => 'approved']))->assertOk();
        $this->assertSame(1, $response->viewData('employees')->total());
        $this->assertCount(1, $response->viewData('changesByEmployee')->get($employee));
        $this->assertSame('approved', $response->viewData('changesByEmployee')->get($employee)->first()->status);
        $this->get(route('human-capital.profile-changes.index', ['q' => 'MSS-002']))->assertOk()->assertDontSee('MSS Cabang Lain');
        $this->get(route('human-capital.profile-changes.index', ['status' => 'invalid']))->assertSessionHasErrors('status');
        $this->get(route('human-capital.profile-changes.index', ['q' => ['invalid']]))->assertSessionHasErrors('q');
        for ($i = 0; $i < 16; $i++) {
            $id = DB::table('pegawai')->insertGetId(['nip' => 'MSS-PAGE-'.$i, 'nama' => 'Halaman '.$i, 'jabatan_id' => $source, 'cabang_id' => $this->palembang, 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
            DB::table('employee_profile_changes')->insert(['employee_id' => $id, 'user_id' => $user->id, 'cabang_id' => $this->palembang, 'field' => 'alamat', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        }
        $page = $this->get(route('human-capital.profile-changes.index', ['page' => 2]))->assertOk()->viewData('employees');
        $this->assertSame(17, $page->total());
        $this->assertCount(2, $page->items());
    }

    public function test_finance_transactions_require_a_recent_location_report_for_the_current_user(): void
    {
        $this->actingAs($this->account('Finance'));
        $this->get(route('sales-orders.index'))->assertRedirect(route('dashboard'))->assertSessionHas('location_required');
        $this->postJson(route('sales-orders.store'), [])->assertForbidden();
        $this->postJson(route('user-activity.heartbeat'), ['latitude' => 0, 'longitude' => 0, 'location_sharing' => true])->assertNoContent();
        $this->get(route('sales-orders.index'))->assertOk();
        $this->travel(4)->minutes();
        $this->get(route('sales-orders.index'))->assertRedirect(route('dashboard'));
        $this->postJson(route('user-activity.heartbeat'), ['latitude' => 0, 'longitude' => 0, 'location_sharing' => true])->assertNoContent();
        $this->postJson(route('user-activity.heartbeat'), ['location_sharing' => false])->assertNoContent();
        $this->get(route('sales-orders.index'))->assertRedirect(route('dashboard'));
    }

    public function test_login_logout_events_and_runtime_are_recorded_without_reopening_a_closed_session(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        $user = $this->account('Finance');
        $this->get(route('login'))->assertOk();
        Auth::guard('web')->login($user);
        $this->assertSame(1, UserActivitySession::count());
        $this->assertDatabaseHas('user_activity_logs', ['user_id' => $user->id, 'kind' => 'login', 'action' => 'Login']);
        $this->travel(2)->minutes();
        $this->withSession(['otp_verified' => true])->postJson(route('user-activity.heartbeat'), [])->assertNoContent();
        $this->assertSame(1, UserActivitySession::count());
        $this->travel(1)->minutes();
        Auth::guard('web')->logout();
        $session = UserActivitySession::firstOrFail();
        $this->assertSame(180, $session->runtimeSeconds());
        $this->assertNotNull($session->login_at);
        $this->assertNotNull($session->logout_at);
        $this->assertSame('logout', $session->sessionStatus());
        app(UserActivityRecorder::class)->touch($user, request());
        $this->assertSame(1, UserActivitySession::count());
        $this->assertDatabaseHas('user_activity_logs', ['user_id' => $user->id, 'kind' => 'logout']);
        $admin = $this->account('Admin');
        $response = $this->actingAs($admin)->get(route('user-logs.index', ['user' => $user->id]));
        $response->assertOk()->assertSee('00:03:00')->assertSee('Login')->assertSee('Logout');
        $row = $response->viewData('users')->firstWhere('id', $user->id);
        $this->assertEquals(180, $row->runtime_seconds);
    }

    public function test_timeout_caps_runtime_without_inventing_a_logout_time(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        $user = $this->account('Finance');
        $this->get(route('login'));
        Auth::guard('web')->login($user);
        $this->travel(15)->minutes();
        $session = UserActivitySession::firstOrFail();
        $this->assertSame('timeout', $session->sessionStatus());
        $this->assertSame(300, $session->runtimeSeconds());
        $this->assertNull($session->logout_at);
        $response = $this->actingAs($this->account('Admin'))->get(route('user-logs.index'));
        $response->assertOk();
        $row = $response->viewData('users')->firstWhere('id', $user->id);
        $this->assertEquals(300, $row->runtime_seconds);
        $this->assertEquals(0, $row->online);
        $this->assertNull($row->last_logout);
    }

    public function test_heartbeat_tabs_share_one_session_and_telemetry_only_updates_the_authenticated_user(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        $user = $this->account('Salesman');
        $other = $this->account('Finance');
        $this->actingAs($user);
        $url = route('user-activity.heartbeat');
        $this->postJson($url, ['latitude' => 0, 'longitude' => 0, 'battery' => 0])->assertNoContent();
        $this->postJson($url, [])->assertNoContent();
        $this->travel(1)->minutes();
        $this->postJson($url, [])->assertNoContent();
        $this->assertSame(1, UserActivitySession::count());
        $session = UserActivitySession::firstOrFail();
        $this->assertSame($user->id, $session->user_id);
        $this->assertSame(60, $session->runtimeSeconds());
        $this->assertNull($session->login_at); // Existing sessions are observed, not backdated.
        $this->assertEquals(0, $session->latitude);
        $this->assertEquals(0, $session->longitude);
        $this->assertSame(0, $session->battery);
        $this->postJson($url, ['user_id' => $other->id, 'runtime_seconds' => 99999, 'action' => 'Created SO'])->assertUnprocessable();
        foreach ([['latitude' => 91, 'longitude' => 10], ['longitude' => 181, 'latitude' => 0], ['latitude' => 10], ['battery' => 101], ['battery' => -1]] as $invalid) {
            $this->postJson($url, $invalid)->assertUnprocessable();
        }
        $this->assertSame(1, UserActivitySession::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertArrayNotHasKey('session_key', $session->toArray());
        $response = $this->actingAs($this->account('Admin'))->get(route('user-logs.index'));
        $response->assertOk()->assertSee('0%');
        $row = $response->viewData('users')->firstWhere('id', $user->id);
        $this->assertEquals(0, $row->last_latitude);
        $this->assertEquals(0, $row->last_longitude);
        $this->assertEquals(0, $row->last_battery);
    }

    public function test_user_log_is_admin_only_and_cannot_read_another_branch_or_mutate_history(): void
    {
        $other = $this->account('Finance', $this->jakarta);
        AuditLog::create(['user_id' => $other->id, 'cabang_id' => $this->jakarta, 'username' => $other->username, 'nama' => 'Nama Rahasia Cabang', 'kind' => 'transaction', 'action' => 'Created SO', 'document_no' => 'SO-RAHASIA', 'occurred_at' => now()]);
        $this->get(route('user-logs.index'))->assertRedirect(route('login'));
        foreach (['Finance', 'Operations', 'Warehouse', 'User', 'Salesman', 'Driver'] as $role) {
            $this->actingAs($this->account($role))->get(route('user-logs.index'))->assertForbidden();
        }
        foreach (['Admin', 'Power Admin'] as $role) {
            $this->actingAs($this->account($role))->get(route('user-logs.index'))->assertOk()->assertDontSee('SO-RAHASIA')->assertDontSee($other->username);
            $this->get(route('user-logs.index', ['user' => $other->id]))->assertNotFound();
        }
        $this->delete(route('user-logs.index'))->assertMethodNotAllowed();
        $this->put(route('user-logs.index'), [])->assertMethodNotAllowed();
        $this->get(route('user-logs.index', ['q' => ['invalid']]))->assertSessionHasErrors('q');
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        auth()->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->get(route('user-logs.index'))->assertRedirect(route('twofactor.setup'));
    }

    public function test_successful_so_create_update_status_and_delete_have_document_snapshots(): void
    {
        $user = $this->account('Finance');
        [$payload, $item] = $this->orderPayload();
        $this->actingAs($user)->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $order = DB::table('sales_order_head')->where('created_by', $user->id)->first();
        $this->assertDatabaseHas('user_activity_logs', ['user_id' => $user->id, 'kind' => 'transaction', 'action' => 'Created SO', 'document_no' => $order->doc_no]);
        $payload['details'][0]['qty'] = 3;
        $this->put(route('sales-orders.update', $order->id), $payload)->assertSessionHasNoErrors();
        $this->assertSame('Updated SO', AuditLog::latest('id')->first()->action);
        $payload['details'][0]['qty'] = 1000;
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->assertSame(2, AuditLog::where('kind', 'transaction')->count());
        $this->delete(route('sales-orders.destroy', $order->id))->assertSessionHasNoErrors();
        $this->assertSame('Deleted SO', AuditLog::latest('id')->first()->action);
        $payload['details'][0]['qty'] = 2;
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $second = DB::table('sales_order_head')->whereNull('deleted_at')->latest('id')->first();
        $credentials = $this->statusCredentials();
        $this->post(route('sales-orders.bulk-status'), ['ids' => [$second->id], 'status' => 'approved'] + $credentials)->assertSessionHasNoErrors();
        $entry = AuditLog::latest('id')->first();
        $this->assertSame('Updated Status SO', $entry->action);
        $this->assertSame('approved', $entry->status);
        $this->assertSame($second->doc_no, $entry->document_no);
        $this->assertStringNotContainsString($credentials['transaction_otp'], json_encode(AuditLog::all()->toArray()));
        $this->assertStringNotContainsString('password', json_encode(AuditLog::all()->toArray()));
        $response = $this->actingAs($this->account('Admin'))->get(route('user-logs.index', ['user' => $user->id]));
        $response->assertOk()->assertSee('Created SO')->assertSee('Updated SO')->assertSee('Deleted SO')->assertSee('Updated Status SO');
    }

    public function test_rollback_and_denied_requests_do_not_create_successful_action_logs(): void
    {
        [$payload] = $this->orderPayload();
        $user = $this->account('Finance');
        DB::unprepared("CREATE TRIGGER reject_log_test BEFORE INSERT ON stok_kartu BEGIN SELECT RAISE(ABORT, 'Simulated stock card failure'); END");
        $this->actingAs($user)->post(route('sales-orders.store'), $payload)->assertServerError();
        $this->assertSame(0, AuditLog::where('kind', 'transaction')->count());
        $this->assertSame(0, DB::table('sales_order_head')->count());
        $this->actingAs($this->account('Warehouse'))->post(route('sales-orders.store'), $payload)->assertForbidden();
        $this->assertSame(0, AuditLog::where('kind', 'transaction')->count());
    }

    public function test_missing_storage_does_not_break_login_or_existing_transactions(): void
    {
        Schema::drop('user_activity_logs');
        Schema::drop('user_activity_sessions');
        $user = $this->account('Finance');
        $this->get(route('login'));
        Auth::guard('web')->login($user);
        [$payload] = $this->orderPayload();
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($this->account('Admin'))->get(route('user-logs.index'))->assertOk()->assertSee('Penyimpanan log belum tersedia');
    }

    public function test_snapshot_names_are_escaped_and_previous_location_survives_unsupported_battery_only_browser(): void
    {
        $user = $this->account('Finance');
        $user->forceFill(['name' => '<script>audit-test</script>'])->save();
        [$payload] = $this->orderPayload();
        $this->actingAs($user)->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $this->postJson(route('user-activity.heartbeat'), ['latitude' => -2.99, 'longitude' => 104.75, 'battery' => 75])->assertNoContent();
        $this->postJson(route('user-activity.heartbeat'), [])->assertNoContent();
        $user->forceFill(['name' => 'Nama Baru'])->save();
        $response = $this->actingAs($this->account('Admin'))->get(route('user-logs.index', ['user' => $user->id]));
        $response->assertOk()->assertSee('&lt;script&gt;audit-test&lt;/script&gt;', false)->assertDontSee('<script>audit-test</script>', false)->assertSee('75%');
        $row = $response->viewData('users')->firstWhere('id', $user->id);
        $this->assertEquals(-2.99, $row->last_latitude);
        $this->assertEquals(104.75, $row->last_longitude);
    }

    public function test_do_actions_are_recorded_for_the_operator_instead_of_the_source_order_creator(): void
    {
        [$payload, $item] = $this->orderPayload();
        $finance = $this->account('Finance');
        $this->actingAs($finance)->post(route('sales-orders.store'), $payload)->assertSessionHasNoErrors();
        $order = DB::table('sales_order_head')->latest('id')->first();
        $this->post(route('sales-orders.bulk-status'), ['ids' => [$order->id], 'status' => 'approved'] + $this->statusCredentials())->assertSessionHasNoErrors();
        $operator = $this->account('Operations');
        $data = ['sales_order_head_id' => $order->id, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 2]]];
        $this->actingAs($operator)->post(route('deliveries.store'), $data)->assertSessionHasNoErrors();
        $delivery = DB::table('delivery_head')->latest('id')->first();
        $this->assertDatabaseHas('user_activity_logs', ['user_id' => $operator->id, 'action' => 'Created DO', 'document_no' => $delivery->doc_no]);
        $this->put(route('deliveries.update', $delivery->id), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('user_activity_logs', ['user_id' => $operator->id, 'action' => 'Updated DO', 'document_no' => $delivery->doc_no]);
        $this->post(route('deliveries.bulk-status'), ['ids' => [$delivery->id], 'status' => 'delivered'] + $this->statusCredentials())->assertSessionHasNoErrors();
        $this->assertSame(3, AuditLog::where('user_id', $operator->id)->where('kind', 'transaction')->count());
        $this->assertSame('Updated Status DO', AuditLog::latest('id')->first()->action);
        $this->assertSame(2, AuditLog::where('user_id', $finance->id)->where('kind', 'transaction')->count());
    }

    public function test_validation_failure_keeps_the_authenticated_session_alive_without_logging_a_successful_action(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        $user = $this->account('Finance');
        $this->get(route('login'));
        Auth::guard('web')->login($user);
        [$payload] = $this->orderPayload();
        $payload['details'][0]['qty'] = 1000;
        $this->travel(4)->minutes();
        $this->post(route('sales-orders.store'), $payload)->assertSessionHasErrors('details.0.qty');
        $this->travel(4)->minutes();
        $session = UserActivitySession::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('online', $session->sessionStatus());
        $this->assertSame(480, $session->runtimeSeconds());
        $this->assertSame(0, AuditLog::where('kind', 'transaction')->count());
    }

    public function test_fortify_two_factor_login_and_logout_preserve_the_tracked_session_across_regeneration(): void
    {
        $user = $this->account('Finance');
        $authenticator = app(Google2FA::class);
        $secret = $authenticator->generateSecretKey();
        $user->forceFill(['two_factor_secret' => encrypt($secret)])->save();
        $field = config('fortify.username', 'email');
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        $this->post('/login', [$field => $user->{$field}, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertSame(1, UserActivitySession::count());
        $this->get(route('dashboard'))->assertRedirect(route('otp.gate'));
        $this->post(route('otp.gate.verify'), ['code' => $authenticator->getCurrentOtp($secret)])->assertRedirect()->assertSessionHas('otp_verified', true);
        $this->assertSame(1, UserActivitySession::count());
        $this->assertNotNull(UserActivitySession::first()->login_at);
        $this->postJson(route('user-activity.heartbeat'), [])->assertNoContent();
        $this->assertSame(1, UserActivitySession::count());
        $this->post(route('logout'))->assertRedirect();
        $this->assertNotNull(UserActivitySession::first()->logout_at);
        $this->assertSame(1, AuditLog::where('kind', 'login')->count());
        $this->assertSame(1, AuditLog::where('kind', 'logout')->count());
    }

    public function test_mobile_salesman_and_driver_must_share_location_before_accessing_menus_or_inputs(): void
    {
        $salesman = $this->account('Salesman', $this->palembang);
        $driver = $this->account('Driver', $this->palembang);

        $this->actingAs($salesman)->withSession(['otp_verified' => true]);
        $dashboard = $this->get(route('mobile.dashboard'));
        $dashboard->assertOk()
            ->assertSee('data-location-shared="false"', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('Menu dan input data dinonaktifkan sampai lokasi perangkat dibagikan', false)
            ->assertSee(route('mobile.profile'), false)
            ->assertSee('data-share-location', false);
        $this->get(route('mobile.profile'))->assertOk();
        $this->get(route('mobile.listing', 'orders'))->assertRedirect(route('mobile.dashboard'))->assertSessionHas('error');
        $this->get(route('mobile.sales-orders.create'))->assertRedirect(route('mobile.dashboard'))->assertSessionHas('error');
        $this->get(route('mobile.customers.create'))->assertRedirect(route('mobile.dashboard'))->assertSessionHas('error');
        $this->post(route('mobile.sales-orders.store'))->assertForbidden();
        $this->post(route('mobile.customers.store'))->assertForbidden();
        $this->get(route('mobile.listing', 'cars'))->assertForbidden();

        // Sending location_sharing=true without coordinates must not unlock access.
        $this->postJson(route('user-activity.heartbeat'), ['location_sharing' => true])->assertNoContent();
        $this->get(route('mobile.listing', 'orders'))->assertRedirect(route('mobile.dashboard'));

        // Sharing valid coordinates unlocks mobile menus and inputs.
        $this->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9909343,
            'longitude' => 104.7565543,
            'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.dashboard'))->assertOk()->assertSee('data-location-shared="true"', false);
        $this->get(route('mobile.listing', 'orders'))->assertOk();
        $this->get(route('mobile.customers.create'))->assertOk();

        // Battery-only heartbeat keeps location active and preserves coordinates.
        $this->postJson(route('user-activity.heartbeat'), ['battery' => 78])->assertNoContent();
        $this->get(route('mobile.listing', 'orders'))->assertOk();

        // Stopping location sharing disables access again while preserving historical coordinates.
        $this->postJson(route('user-activity.heartbeat'), ['location_sharing' => false])->assertNoContent();
        $this->get(route('mobile.listing', 'orders'))->assertRedirect(route('mobile.dashboard'));
        $this->post(route('mobile.sales-orders.store'))->assertForbidden();
        $session = UserActivitySession::where('user_id', $salesman->id)->latest('id')->firstOrFail();
        $this->assertNotNull($session->latitude);
        $this->assertNotNull($session->longitude);
        $this->assertNotNull($session->location_reported_at);

        // Switching to driver requires driver's own active location.
        $this->actingAs($driver)->withSession(['otp_verified' => true]);
        $this->get(route('mobile.listing', 'cars'))->assertRedirect(route('mobile.dashboard'));
        $this->get(route('mobile.listing', 'loads'))->assertRedirect(route('mobile.dashboard'));
        $this->get(route('mobile.listing', 'orders'))->assertForbidden();

        $this->postJson(route('user-activity.heartbeat'), [
            'latitude' => -2.9911111,
            'longitude' => 104.7577777,
            'location_sharing' => true,
        ])->assertNoContent();
        $this->get(route('mobile.listing', 'cars'))->assertOk();
        $this->get(route('mobile.listing', 'loads'))->assertOk();
    }

    public function test_palembang_hc_and_power_admin_can_manage_employees_across_branches(): void
    {
        (require database_path('migrations/2026_11_08_000004_create_mutasi_pegawai_table.php'))->up();
        (require database_path('migrations/2026_12_29_000001_create_employee_profile_changes_table.php'))->up();
        Role::firstOrCreate(['name' => 'HC', 'guard_name' => 'web']);
        $user = $this->account('Salesman', $this->jakarta);
        $job = DB::table('jabatan')->insertGetId(['kode' => 'HC-GLOBAL', 'nama' => 'Staf Jakarta', 'kategori' => 'staff_engineer', 'status' => 'active', 'cabang_id' => $this->jakarta]);
        $employee = DB::table('pegawai')->insertGetId(['nip' => '008998', 'nama' => 'Pegawai Jakarta', 'user_id' => $user->id, 'jabatan_id' => $job, 'cabang_id' => $this->jakarta, 'grade' => '8', 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        $this->actingAs($user)->post(route('profile-changes.store'), ['field' => 'nama', 'value' => 'Usulan Jakarta'])->assertSessionHasNoErrors();
        $change = DB::table('employee_profile_changes')->first();
        foreach (['HC', 'Power Admin'] as $role) {
            $this->actingAs($this->account($role, $this->palembang))->withSession(['otp_verified' => true]);
            $this->get(route('human-capital.employees.index'))->assertOk()->assertSee('Pegawai Jakarta');
            $this->get(route('human-capital.employees.show', $employee))->assertOk();
            $this->get(route('human-capital.profile-changes.index'))->assertOk()->assertSee('Usulan Jakarta');
            $this->get(route('human-capital.transfers.create'))->assertOk()->assertSee('Pegawai Jakarta');
        }
        $this->post(route('human-capital.profile-changes.review', $change->id), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'nama' => 'Usulan Jakarta']);
        $this->actingAs($this->account('Admin', $this->palembang))->get(route('human-capital.employees.show', $employee))->assertNotFound();
        $this->actingAs($this->account('HC', $this->jakarta))->get(route('human-capital.employees.show', $employee))->assertOk();
        $this->get(route('human-capital.users.index'))->assertForbidden();
        $this->get(route('purchase-orders.index'))->assertForbidden();
        $targetJob = DB::table('jabatan')->insertGetId(['kode' => 'HC-DEST', 'nama' => 'Staf Palembang', 'kategori' => 'staff_engineer', 'status' => 'active', 'cabang_id' => $this->palembang]);
        DB::table('pegawai')->insert(['nip' => '008996', 'nama' => 'Pegawai Palembang Test', 'jabatan_id' => $targetJob, 'cabang_id' => $this->palembang, 'grade' => '8', 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        $this->actingAs($this->account('Power Admin', $this->jakarta))->get(route('human-capital.employees.index'))->assertOk()->assertDontSee('Pegawai Palembang Test');
        $options = $this->actingAs($this->account('HC', $this->palembang))->getJson(route('human-capital.transfers.options', ['pegawai_id' => $employee, 'jenis' => 'rotasi', 'cabang_tujuan_id' => $this->palembang]));
        $options->assertOk()->assertJsonFragment(['id' => (string) $targetJob]);
        $this->post(route('human-capital.transfers.store'), ['pegawai_id' => $employee, 'jenis' => 'rotasi', 'cabang_tujuan_id' => $this->palembang, 'jabatan_tujuan_id' => $targetJob, 'grade_tujuan' => 8, 'snapshot' => $options->json('snapshot'), 'alasan' => 'Mutasi pusat'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'cabang_id' => $this->palembang, 'jabatan_id' => $targetJob]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'cabang_id' => $this->palembang]);
    }

    public function test_branch_admin_can_transfer_only_own_employee_and_linked_account(): void
    {
        (require database_path('migrations/2026_11_08_000004_create_mutasi_pegawai_table.php'))->up();
        $admin = $this->account('Admin', $this->palembang);
        $user = $this->account('Salesman', $this->palembang);
        $source = DB::table('jabatan')->insertGetId(['kode' => 'MOVE-S', 'nama' => 'Staf Asal', 'kategori' => 'staff_engineer', 'status' => 'active', 'cabang_id' => $this->palembang]);
        $target = DB::table('jabatan')->insertGetId(['kode' => 'MOVE-D', 'nama' => 'Staf Tujuan', 'kategori' => 'staff_engineer', 'status' => 'active', 'cabang_id' => $this->jakarta]);
        $employee = DB::table('pegawai')->insertGetId(['nip' => '008991', 'nama' => 'Pegawai Mutasi', 'user_id' => $user->id, 'jabatan_id' => $source, 'cabang_id' => $this->palembang, 'grade' => '8', 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        $other = DB::table('pegawai')->insertGetId(['nip' => '008992', 'nama' => 'Pegawai Cabang Lain', 'jabatan_id' => $target, 'cabang_id' => $this->jakarta, 'grade' => '8', 'tanggal_masuk' => '2020-01-01', 'status' => 'active']);
        $this->actingAs($admin)->get(route('human-capital.transfers.index'))->assertOk()->assertSee('Buat Mutasi');
        $this->get(route('human-capital.transfers.create'))->assertOk()->assertSee('Pegawai Mutasi')->assertDontSee('Pegawai Cabang Lain');
        $this->getJson(route('human-capital.transfers.options', ['pegawai_id' => $other, 'jenis' => 'rotasi', 'cabang_tujuan_id' => $this->palembang]))->assertUnprocessable();
        $options = $this->getJson(route('human-capital.transfers.options', ['pegawai_id' => $employee, 'jenis' => 'rotasi', 'cabang_tujuan_id' => $this->jakarta]));
        $options->assertOk()->assertJsonFragment(['id' => (string) $target]);
        $payload = ['pegawai_id' => $employee, 'jenis' => 'rotasi', 'cabang_tujuan_id' => $this->jakarta, 'jabatan_tujuan_id' => $target, 'grade_tujuan' => 8, 'snapshot' => $options->json('snapshot'), 'alasan' => 'Mutasi cabang'];
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['pegawai_id' => $other]))->assertSessionHasErrors('pegawai_id');
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['jabatan_tujuan_id' => $source]))->assertSessionHasErrors('jabatan_tujuan_id');
        DB::table('users')->where('id', $user->id)->update(['cabang_id' => $this->jakarta]);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasErrors('pegawai_id');
        $this->assertDatabaseMissing('mutasi_pegawai', ['pegawai_id' => $employee]);
        DB::table('users')->where('id', $user->id)->update(['cabang_id' => $this->palembang]);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $employee, 'cabang_id' => $this->jakarta, 'jabatan_id' => $target]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'cabang_id' => $this->jakarta]);
        $this->assertDatabaseHas('mutasi_pegawai', ['pegawai_id' => $employee, 'cabang_asal_id' => $this->palembang, 'cabang_tujuan_id' => $this->jakarta]);
        $this->actingAs($this->account('Finance'))->get(route('human-capital.transfers.create'))->assertForbidden();
    }

    private function account(string $role, ?int $branch = null): User
    {
        $user = User::factory()->create(['username' => 'log_'.Str::lower(Str::random(10)), 'role_id' => Role::where('name', $role)->value('id'), 'two_factor_secret' => encrypt('log-test-only'), 'two_factor_confirmed_at' => now()]);
        $user->forceFill(['cabang_id' => $branch ?? $this->palembang])->save();

        return $user;
    }

    private function orderPayload(): array
    {
        $b = ['cabang_id' => $this->palembang];
        $group = DB::table('group_customer')->insertGetId($b + ['kode' => 'LOG-GRP', 'nama' => 'Log Group']);
        $customer = DB::table('customer')->insertGetId($b + ['kode' => 'LOG-CUS', 'nama' => 'Log Customer', 'group_customer_id' => $group]);
        $item = DB::table('barang')->insertGetId($b + ['sku' => 'LOG-ITEM', 'nama' => 'Log Item', 'isi1' => 1]);
        DB::table('harga_jual')->insert($b + ['barang_id' => $item, 'gorup_customer_id' => $group, 'harga' => 100]);
        $warehouse = DB::table('gudang')->insertGetId($b + ['kode' => 'GDG-M01', 'nama' => 'Gudang Utama']);
        DB::table('stok_barang')->insert($b + ['barang_id' => $item, 'gudang_id' => $warehouse, 'qty_available' => 20]);

        return [['customer_id' => $customer, 'status' => 'draft', 'details' => [['barang_id' => $item, 'qty' => 2, 'dpp' => 0]]], $item];
    }

    private function statusCredentials(): array
    {
        $authenticator = app(Google2FA::class);
        $secret = $authenticator->generateSecretKey();
        auth()->user()->forceFill(['two_factor_secret' => encrypt($secret)])->save();

        return ['current_password' => 'password', 'transaction_otp' => $authenticator->getCurrentOtp($secret)];
    }
}
