<?php

namespace Tests\Feature;

use App\Actions\Jetstream\AddTeamMember;
use App\Actions\Jetstream\CreateTeam;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Http\Middleware\UseBranchContext;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\JobPosition;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\HumanCapitalBranchEmployeeSeeder;
use Database\Seeders\HumanCapitalEmployeeSeeder;
use Database\Seeders\HumanCapitalPositionCoverageSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HumanCapitalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Only create the tables used by HC, in a disposable in-memory database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null, 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.foreign_key_constraints' => true]);
        DB::purge('sqlite');
        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_05_01_131857_add_two_factor_columns_to_users_table.php',
            '2026_05_01_132139_create_teams_table.php',
            '2026_05_01_132140_create_team_user_table.php',
            '2026_05_01_132141_create_team_invitations_table.php',
            '2026_05_01_132212_create_permission_tables.php',
            '2026_05_10_194500_add_username_to_users_table.php',
            '2026_05_13_000001_add_role_to_users_table.php',
            '2026_11_08_000001_create_human_capital_tables.php',
            '2026_11_08_000002_add_kategori_to_jabatan_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        // The existing cabang table uses these historical location column names.
        Schema::create('cabang', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            foreach (['Alamat Lokasi', 'Provinsi', 'Kode_Pos', 'Kota'] as $column) {
                $table->string($column, 112);
            }
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_11_08_000003_add_cabang_id_to_pegawai_table.php'))->up();
        (require database_path('migrations/2026_11_08_000004_create_mutasi_pegawai_table.php'))->up();
        (require database_path('migrations/2026_11_21_000001_add_cabang_id_to_users_table.php'))->up();

        Schema::table('teams', function (Blueprint $table) {
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->restrictOnDelete();
        });
        // These tests cover HC workflows independently. BranchIsolationTest exercises web branch enforcement.
        $this->withoutMiddleware([EnsureTwoFactorEnabled::class, UseBranchContext::class]);
        $this->withoutVite();
    }

    public function test_power_admin_can_create_and_update_users_without_exposing_passwords(): void
    {
        $actor = $this->userWithRole('Power Admin');
        $this->actingAs($actor);
        $role = Role::where('name', 'User')->firstOrFail();
        $branch = Branch::forceCreate([
            'kode' => 'CB-JKT', 'nama' => 'Cabang Jakarta', 'Alamat Lokasi' => 'Jalan Contoh',
            'Provinsi' => 'DKI Jakarta', 'Kota' => 'Jakarta', 'Kode_Pos' => '00123',
        ]);
        $deletedBranch = $branch->replicate();
        $deletedBranch->kode = 'CB-LAMA';
        $deletedBranch->save();
        $deletedBranch->delete();
        $this->get(route('human-capital.users.create'))->assertOk()
            ->assertSee('name="cabang_id"', false)->assertSee('CB-JKT - Cabang Jakarta')->assertDontSee('CB-LAMA');

        $payload = [
            'name' => 'HC Test', 'username' => ' HC_TEST ', 'email' => 'hc@example.test',
            'role_id' => $role->id, 'password' => 'SecureTest123!', 'password_confirmation' => 'SecureTest123!',
        ];
        $this->post(route('human-capital.users.store'), $payload)->assertSessionHasErrors('cabang_id');
        foreach ([$deletedBranch->id, $deletedBranch->id + 1, ['invalid']] as $invalidBranch) {
            $this->post(route('human-capital.users.store'), $payload + ['cabang_id' => $invalidBranch])
                ->assertSessionHasErrors('cabang_id');
        }
        $this->assertDatabaseMissing('users', ['username' => 'hc_test']);
        $this->post(route('human-capital.users.store'), $payload + ['cabang_id' => $branch->id])
            ->assertRedirect(route('human-capital.users.index'))->assertSessionHasNoErrors();

        $user = User::where('username', 'hc_test')->firstOrFail();
        $this->assertTrue(Hash::check('SecureTest123!', $user->password));
        $this->assertSame($role->id, $user->role_id);
        $this->assertSame($branch->id, $user->cabang_id);
        $this->assertSame(0, $user->ownedTeams()->count());
        $this->assertNull($user->current_team_id);
        $passwordHash = $user->password;
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->put(route('human-capital.users.update', $user), [
            'name' => 'Updated User', 'username' => $user->username, 'email' => 'updated@example.test',
            'role_id' => $role->id, 'password' => '', 'password_confirmation' => '', 'two_factor_secret' => 'ignored',
        ])->assertSessionHasNoErrors()->assertRedirect(route('human-capital.users.index'));

        $this->assertSame($passwordHash, $user->fresh()->password);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertSame($branch->id, $user->fresh()->cabang_id);
        $this->get(route('human-capital.users.index'))->assertOk()->assertSee('Updated User')->assertDontSee($passwordHash);
        $this->get(route('human-capital.users.edit', $user))->assertOk()->assertDontSee($passwordHash)
            ->assertSee('value="'.$branch->id.'" selected', false)->assertDontSee('CB-LAMA');

        $editPayload = [
            'name' => $user->name, 'username' => $user->username, 'email' => $user->fresh()->email,
            'role_id' => $role->id, 'password' => 'ChangedTest123!', 'password_confirmation' => 'ChangedTest123!',
        ];
        foreach ([$deletedBranch->id, $deletedBranch->id + 1, null] as $invalidBranch) {
            $this->put(route('human-capital.users.update', $user), $editPayload + ['cabang_id' => $invalidBranch])
                ->assertSessionHasErrors('cabang_id');
        }
        $branch->delete();
        $this->get(route('human-capital.users.edit', $user))->assertOk()->assertSee('Cabang Jakarta (Tidak Aktif)');
        $this->put(route('human-capital.users.update', $user), $editPayload + ['cabang_id' => $branch->id])
            ->assertSessionHasNoErrors();

        $newBranch = $branch->replicate();
        $newBranch->forceFill(['kode' => 'CB-BDG', 'nama' => 'Cabang Bandung', 'deleted_at' => null])->save();
        $this->put(route('human-capital.users.update', $user), $editPayload + ['cabang_id' => $newBranch->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($newBranch->id, $user->fresh()->cabang_id);
        $this->assertTrue(Hash::check('ChangedTest123!', $user->fresh()->password));

        $this->get(route('human-capital.users.edit', $actor))->assertOk()->assertSee('Belum ditetapkan');
        $this->put(route('human-capital.users.update', $actor), [
            'name' => $actor->name, 'username' => $actor->username, 'email' => $actor->email,
            'role_id' => $actor->role_id, 'cabang_id' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull($actor->fresh()->cabang_id);
    }

    public function test_master_warehouse_supports_shared_branches_and_limits_branch_staff(): void
    {
        $this->actingAs($powerAdmin = $this->userWithRole('Power Admin'));
        foreach (['JKT' => 'Cabang Jakarta', 'BDG' => 'Cabang Bandung', 'SBY' => 'Cabang Surabaya'] as $code => $name) {
            $this->post(route('human-capital.branches.store'), array_replace($this->branchData($code), ['nama' => $name]))
                ->assertSessionHasNoErrors();
        }
        $branches = Branch::query()->pluck('id', 'kode');
        Schema::create('gudang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        $legacy = Warehouse::create(['kode' => 'GDG-LAMA', 'nama' => 'Gudang Lama Surabaya', 'cabang_id' => $branches['SBY'], 'status' => 'active']);
        (require database_path('migrations/2026_11_21_000002_create_gudang_cabang_table.php'))->up();
        $this->assertDatabaseHas('gudang_cabang', ['gudang_id' => $legacy->id, 'cabang_id' => $branches['SBY']]);

        $payload = ['kode' => 'GDG-BERSAMA', 'nama' => 'Gudang Bersama', 'status' => 'inactive'];
        $this->get(route('warehouses.create'))->assertOk()->assertSee('name="cabang_ids[]"', false)->assertSee('multiple');
        $this->post(route('warehouses.store'), $payload + ['cabang_ids' => [$branches['JKT'], 9999]])
            ->assertSessionHasErrors('cabang_ids.1');
        $this->post(route('warehouses.store'), $payload + ['cabang_ids' => [$branches['JKT'], $branches['BDG']]])
            ->assertSessionHasNoErrors()->assertRedirect(route('warehouses.index'));
        $shared = Warehouse::where('kode', 'GDG-BERSAMA')->firstOrFail();
        $this->assertEqualsCanonicalizing([$branches['JKT'], $branches['BDG']], $shared->branches()->allRelatedIds()->all());
        $this->get(route('warehouses.index'))->assertSee('Cabang Bandung, Cabang Jakarta')->assertSee('Gudang Lama Surabaya');

        $warehouseUser = $this->userWithRole('Warehouse');
        $warehouseUser->forceFill(['cabang_id' => $branches['JKT']])->save();
        $this->actingAs($warehouseUser)->get(route('warehouses.index'))->assertOk()->assertSee('Gudang Bersama')
            ->assertDontSee('Gudang Lama Surabaya')->assertDontSee('Cabang Bandung');
        $this->get(route('warehouses.create'))->assertOk()->assertSee('Cabang Jakarta')->assertDontSee('name="cabang_ids[]"', false);
        $local = ['kode' => 'GDG-LOKAL', 'nama' => 'Gudang Buatan Warehouse', 'status' => 'inactive'];
        $this->post(route('warehouses.store'), $local + ['cabang_ids' => [$branches['SBY']]])->assertSessionHasErrors('cabang_ids');
        $this->post(route('warehouses.store'), $local)->assertSessionHasNoErrors()->assertRedirect(route('warehouses.index'));
        $localWarehouse = Warehouse::where('kode', 'GDG-LOKAL')->firstOrFail();
        $this->assertSame([$branches['JKT']], $localWarehouse->branches()->allRelatedIds()->all());
        $this->put(route('warehouses.update', $shared), array_replace($payload, ['nama' => 'Gudang Bersama Diperbarui']))
            ->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$branches['JKT'], $branches['BDG']], $shared->branches()->allRelatedIds()->all());
        $this->get(route('warehouses.edit', $legacy))->assertForbidden();
        $this->put(route('warehouses.update', $legacy), $payload)->assertForbidden();
        $this->post(route('warehouses.toggle-status', $legacy))->assertForbidden();
        $this->delete(route('warehouses.destroy', $legacy))->assertForbidden();

        $admin = $this->userWithRole('Admin');
        $admin->forceFill(['cabang_id' => $branches['BDG']])->save();
        $this->actingAs($admin)->get(route('warehouses.index'))->assertOk()->assertSee('Gudang Bersama Diperbarui')
            ->assertDontSee('Gudang Buatan Warehouse')->assertDontSee('Gudang Lama Surabaya');

        $head = $this->userWithRole('User');
        $position = JobPosition::create(['kode' => 'WH-BOH', 'nama' => 'Branch Head', 'kategori' => 'branch_head', 'status' => 'active']);
        Employee::create(array_replace($this->employeeData($position), ['user_id' => $head->id, 'cabang_id' => $branches['JKT']]));
        $this->actingAs($head)->get(route('warehouses.index'))->assertOk()->assertSee('Gudang Buatan Warehouse')
            ->assertSee('Gudang Bersama Diperbarui')->assertDontSee('Gudang Lama Surabaya')->assertDontSee('Tambah Gudang');
        $this->get(route('warehouses.edit', $shared))->assertForbidden();
        $this->actingAs($this->userWithRole('User'))->get(route('warehouses.index'))->assertForbidden();

        $this->actingAs($warehouseUser)->delete(route('warehouses.destroy', $shared))->assertSessionHas('success');
        $this->assertDatabaseHas('gudang', ['id' => $shared->id, 'cabang_id' => $branches['BDG'], 'deleted_at' => null]);
        $this->assertSame([$branches['BDG']], $shared->branches()->allRelatedIds()->all());
        $this->actingAs($powerAdmin)->put(route('warehouses.update', $shared), $payload + ['cabang_ids' => [$branches['JKT'], $branches['BDG']]])
            ->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$branches['JKT'], $branches['BDG']], $shared->branches()->allRelatedIds()->all());
    }

    public function test_user_list_displays_and_filters_origin_branch(): void
    {
        $this->actingAs($this->userWithRole('Power Admin'));
        foreach (['CB-JKT' => 'Cabang Jakarta', 'CB-BDG' => 'Cabang Bandung'] as $code => $name) {
            $this->post(route('human-capital.branches.store'), array_replace($this->branchData($code), ['nama' => $name]))
                ->assertSessionHasNoErrors();
        }
        $jakarta = Branch::where('kode', 'CB-JKT')->firstOrFail();
        $bandung = Branch::where('kode', 'CB-BDG')->firstOrFail();
        $this->userWithRole('User')->forceFill(['name' => 'User Cabang A', 'cabang_id' => $jakarta->id])->save();
        $this->userWithRole('User')->forceFill(['name' => 'User Cabang B', 'cabang_id' => $jakarta->id])->save();
        $this->userWithRole('User')->forceFill(['name' => 'User Cabang C', 'email' => 'pilihan@example.test', 'cabang_id' => $bandung->id])->save();

        $this->get(route('human-capital.users.index'))->assertOk()
            ->assertSeeInOrder(['name="cabang_id"', 'name="q"', '>Cabang Asal<', '>Cabang Jakarta<'], false)
            ->assertSee('Belum ditetapkan')->assertSee('User Cabang C');
        $this->get(route('human-capital.users.index', ['cabang_id' => $jakarta->id]))->assertOk()
            ->assertSee('value="'.$jakarta->id.'" selected', false)
            ->assertSee('User Cabang A')->assertSee('User Cabang B')->assertDontSee('User Cabang C');
        $this->get(route('human-capital.users.index', ['cabang_id' => $jakarta->id, 'q' => 'User Cabang A']))->assertOk()
            ->assertSee('User Cabang A')->assertDontSee('User Cabang B');
        $this->get(route('human-capital.users.index', ['cabang_id' => $jakarta->id, 'q' => 'pilihan']))->assertOk()
            ->assertSee('User tidak ditemukan.')->assertDontSee('User Cabang C');

        $bandung->delete();
        $this->get(route('human-capital.users.index'))->assertOk()
            ->assertSee('>Cabang Bandung<', false)->assertDontSee('CB-BDG');
        $this->get(route('human-capital.users.index', ['cabang_id' => $bandung->id]))->assertSessionHasErrors('cabang_id');
    }

    public function test_admin_cannot_manage_users_or_assign_roles(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $target = $this->userWithRole('User');
        foreach (['index', 'create', 'edit'] as $action) {
            $this->get(route('human-capital.users.'.$action, $action === 'edit' ? $target : []))->assertForbidden();
        }
        $this->post(route('human-capital.users.store'), [])->assertForbidden();
        $this->put(route('human-capital.users.update', $target), ['role_id' => Role::where('name', 'Power Admin')->value('id')])->assertForbidden();
        $this->assertTrue($target->fresh()->hasAppRole('User'));
        $this->get(route('human-capital.employees.index'))->assertOk()->assertDontSee(route('human-capital.users.index'), false);
    }

    public function test_power_admin_cannot_change_own_role(): void
    {
        $actor = $this->userWithRole('Power Admin');
        $this->actingAs($actor)->put(route('human-capital.users.update', $actor), [
            'name' => $actor->name, 'username' => $actor->username, 'email' => $actor->email,
            'role_id' => Role::where('name', 'User')->value('id'),
        ])->assertSessionHasErrors('role_id');
        $this->assertTrue($actor->fresh()->isPowerAdmin());
    }

    public function test_user_validation_rejects_duplicates_invalid_roles_and_password_confirmation(): void
    {
        $actor = $this->userWithRole('Power Admin');
        $this->actingAs($actor)->post(route('human-capital.users.store'), [
            'name' => 'Invalid User', 'username' => $actor->username, 'email' => $actor->email,
            'role_id' => 999999, 'password' => 'SecureTest123!', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['username', 'email', 'role_id', 'password']);
        $this->assertSame(1, User::count());

        $this->post(route('human-capital.users.store'), [
            'username' => ['invalid'], 'email' => ['invalid'], 'role_id' => ['invalid'],
        ])->assertSessionHasErrors(['username', 'email', 'role_id']);
    }

    public function test_admin_can_manage_positions_and_employee_details(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $this->post(route('human-capital.positions.store'), [
            'kode' => 'HC-01', 'nama' => 'HC Officer', 'kategori' => 'staff_engineer', 'deskripsi' => 'Administrasi SDM',
            'tanggung_jawab' => 'Kelola data pegawai', 'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect(route('human-capital.positions.index'));
        $position = JobPosition::firstOrFail();
        $this->put(route('human-capital.positions.update', $position), [
            'kode' => 'HC-01', 'nama' => 'HC Specialist', 'kategori' => 'staff_engineer', 'status' => 'active',
        ])->assertSessionHasNoErrors();
        $linkedUser = $this->userWithRole('User');
        $payload = $this->employeeData($position) + ['user_id' => $linkedUser->id, 'branch' => 'Jakarta'];
        $this->post(route('human-capital.employees.store'), $payload)->assertSessionHasNoErrors();
        $employee = Employee::firstOrFail();
        $this->assertSame('5500000.25', $employee->salary);
        $this->get(route('human-capital.employees.show', $employee))->assertOk()->assertSee('HC Specialist')->assertSee('5.500.000,25')->assertSee('Jakarta');
        $payload['salary'] = '6000000.50';
        $payload['status'] = 'inactive';
        $this->put(route('human-capital.employees.update', $employee), $payload)->assertSessionHasNoErrors();
        $this->assertSame('6000000.50', $employee->fresh()->salary);
        $this->assertSame('inactive', $employee->fresh()->status);

        $this->delete(route('human-capital.employees.destroy', $employee))->assertRedirect(route('human-capital.employees.index'));
        $this->assertDatabaseMissing('pegawai', ['id' => $employee->id]);
        $this->assertDatabaseHas('users', ['id' => $linkedUser->id]);
        $this->delete(route('human-capital.positions.destroy', $position))->assertRedirect(route('human-capital.positions.index'));
        $this->assertDatabaseMissing('jabatan', ['id' => $position->id]);
    }

    public function test_position_in_use_cannot_be_deleted_in_backend_or_database(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $position = $this->position();
        Employee::create($this->employeeData($position));
        $this->delete(route('human-capital.positions.destroy', $position))->assertSessionHas('error');
        $this->assertDatabaseHas('jabatan', ['id' => $position->id]);
        $this->expectException(QueryException::class);
        $position->delete();
    }

    public function test_employee_validation_rejects_duplicate_nip_account_and_invalid_compensation(): void
    {
        $actor = $this->userWithRole('Admin');
        $this->actingAs($actor);
        $position = $this->position();
        $payload = $this->employeeData($position) + ['user_id' => $actor->id];
        Employee::create($payload);
        $this->post(route('human-capital.employees.store'), array_replace($payload, [
            'salary' => '-10', 'tunjangan' => '1.234', 'tanggal_lahir' => '2099-01-01',
        ]))->assertSessionHasErrors(['nip', 'user_id', 'salary', 'tunjangan', 'tanggal_lahir']);
        $this->assertSame(1, Employee::count());
    }

    public function test_inactive_positions_cannot_be_assigned_but_existing_assignment_can_be_kept(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $position = $this->position();
        $employee = Employee::create($this->employeeData($position));
        $position->update(['status' => 'inactive']);
        $this->post(route('human-capital.employees.store'), array_replace($this->employeeData($position), ['nip' => 'NEW']))->assertSessionHasErrors('jabatan_id');
        $this->put(route('human-capital.employees.update', $employee), $this->employeeData($position))->assertSessionHasNoErrors();
        $this->get(route('human-capital.employees.edit', $employee))->assertOk()->assertSee('Tidak Aktif');
    }

    public function test_non_admin_roles_cannot_access_employee_salary_or_write_hc_records(): void
    {
        $position = $this->position();
        $employee = Employee::create($this->employeeData($position));
        foreach (['User', 'Finance', 'Operations', 'Warehouse', 'Salesman'] as $role) {
            $this->actingAs($this->userWithRole($role));
            $this->get(route('human-capital.users.index'))->assertForbidden();
            foreach (['employees' => $employee, 'positions' => $position] as $section => $record) {
                $this->get(route('human-capital.'.$section.'.index'))->assertForbidden();
                $this->get(route('human-capital.'.$section.'.create'))->assertForbidden();
                $this->get(route('human-capital.'.$section.'.edit', $record))->assertForbidden();
                $this->post(route('human-capital.'.$section.'.store'), [])->assertForbidden();
                $this->put(route('human-capital.'.$section.'.update', $record), [])->assertForbidden();
                $this->delete(route('human-capital.'.$section.'.destroy', $record))->assertForbidden();
            }
            $this->get(route('human-capital.employees.show', $employee))->assertForbidden();
        }
        $this->assertSame(1, Employee::count());
        $this->assertSame(1, JobPosition::count());
    }

    public function test_hc_pages_render_search_and_escape_user_input(): void
    {
        $this->actingAs($this->userWithRole('Power Admin'));
        $position = $this->position();
        $position->update(['deskripsi' => '<script>alert(1)</script>']);
        $employee = Employee::create($this->employeeData($position));
        foreach (['users', 'employees', 'positions'] as $section) {
            $this->get(route('human-capital.'.$section.'.index'))->assertOk()->assertSee('Managed Human Capital');
            $this->get(route('human-capital.'.$section.'.create'))->assertOk();
            $this->get(route('human-capital.'.$section.'.index', ['q' => 'not-found-123']))->assertOk()->assertSee('tidak ditemukan');
            $this->get(route('human-capital.'.$section.'.index', ['q' => ['invalid']]))->assertSessionHasErrors('q');
        }
        $this->get(route('human-capital.positions.index'))->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('human-capital.positions.edit', $position))->assertOk();
        $this->get(route('human-capital.employees.edit', $employee))->assertOk();
    }

    public function test_guest_and_two_factor_requirements_are_preserved(): void
    {
        $this->get(route('human-capital.employees.index'))->assertRedirect(route('login'));
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        $actor = $this->userWithRole('Admin');
        $this->actingAs($actor)->get(route('human-capital.employees.index'))->assertRedirect(route('otp.gate'));
        $this->withSession(['otp_verified' => true])->get(route('human-capital.employees.index'))->assertOk();
        $actor->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->get(route('human-capital.employees.index'))->assertRedirect(route('twofactor.setup'));
    }

    public function test_existing_team_authorization_is_preserved(): void
    {
        $branchId = $this->prepareBranchPopulation()['head']->id;
        $owner = $this->userInBranch('User', $branchId);
        $team = $owner->ownedTeams()->create(['name' => 'HC Team', 'personal_team' => false]);
        $team->forceFill(['cabang_id' => $branchId])->save();
        $powerAdmin = $this->userInBranch('Power Admin', $branchId);
        $this->assertTrue($powerAdmin->can('update', $team));
        $this->assertTrue($owner->can('update', $team));
        $admin = $this->userWithRole('Admin');
        $this->assertFalse($admin->can('update', $team));
        $this->actingAs($admin)->get(route('teams.create'))->assertForbidden();
        $this->assertNull($powerAdmin->currentTeam);
        $this->actingAs($powerAdmin)->get(route('human-capital.users.index'))->assertOk()
            ->assertSee('>Teams Group<', false)->assertSee('>Buat Grup<', false)
            ->assertSee('HC Team')->assertSee(route('teams.show', $team), false);
        $this->get(route('teams.create'))->assertOk()->assertSee('Detail Teams Group')->assertSee('Buat Grup');
        $newGroup = app(CreateTeam::class)->create($powerAdmin, ['name' => 'Grup Operasional']);
        $this->assertDatabaseHas('teams', ['id' => $newGroup->id, 'user_id' => $powerAdmin->id, 'personal_team' => false]);
        $this->get(route('teams.show', $team))->assertOk()->assertSee('HC Team');
        $member = $this->userInBranch('User', $branchId);
        app(AddTeamMember::class)->add($powerAdmin, $team, $member->email, 'user');
        $this->assertDatabaseHas('team_user', ['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'user']);

        $this->assertTrue($owner->switchTeam($team));
        $this->actingAs($owner)->get(route('teams.show', $team))->assertOk()
            ->assertSee('HC Team')->assertDontSee(route('purchase-orders.index'), false);
        $this->get(route('purchase-orders.index'))->assertForbidden();
    }

    public function test_power_admin_can_remove_a_collaboration_group_but_not_a_personal_team(): void
    {
        $branchId = $this->prepareBranchPopulation()['head']->id;
        $powerAdmin = $this->userInBranch('Power Admin', $branchId);
        $owner = $this->userInBranch('User', $branchId);
        $member = $this->userInBranch('Finance', $branchId);
        $group = $owner->ownedTeams()->create(['name' => 'Grup Kolaborasi', 'personal_team' => false]);
        $group->forceFill(['cabang_id' => $branchId])->save();
        $personal = $owner->ownedTeams()->create(['name' => 'Tim Pribadi', 'personal_team' => true]);
        $personal->forceFill(['cabang_id' => $branchId])->save();
        $group->users()->attach($member, ['role' => 'user']);
        $this->assertTrue($member->switchTeam($group));
        $removeUrl = route('human-capital.teams.destroy', $group);
        $personalUrl = route('human-capital.teams.destroy', $personal);
        $indexUrl = route('human-capital.users.index');

        $this->actingAs($this->userWithRole('Admin'))->delete($removeUrl)->assertForbidden();
        $this->assertDatabaseHas('teams', ['id' => $group->id]);

        $this->actingAs($powerAdmin)->get($indexUrl)->assertOk()
            ->assertSee('action="'.$removeUrl.'"', false)->assertSee('Hapus grup Grup Kolaborasi?')
            ->assertDontSee('action="'.$personalUrl.'"', false);
        $this->from($indexUrl)->delete($personalUrl)->assertRedirect($indexUrl)
            ->assertSessionHasErrorsIn('deleteTeam', 'team');
        $this->assertDatabaseHas('teams', ['id' => $personal->id]);

        $this->delete($removeUrl)->assertRedirect($indexUrl)->assertSessionHas('success');
        $this->assertDatabaseMissing('teams', ['id' => $group->id]);
        $this->assertDatabaseMissing('team_user', ['team_id' => $group->id]);
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role_id' => $owner->role_id]);
        $this->assertDatabaseHas('users', ['id' => $member->id, 'role_id' => $member->role_id, 'current_team_id' => null]);
    }

    #[DataProvider('employmentCategories')]
    public function test_category_grade_boundaries_and_nip_format_are_enforced(
        string $category, int $minimum, int $maximum, string $firstNip, string $secondNip, string $invalidNip
    ): void {
        $this->actingAs($this->userWithRole('Admin'));
        $position = $this->position();
        $position->update(['kategori' => $category]);
        foreach ([[$minimum, $firstNip], [$maximum, $secondNip]] as [$grade, $nip]) {
            $this->post(route('human-capital.employees.store'), array_replace($this->employeeData($position), [
                'nip' => $nip, 'grade' => (string) $grade,
            ]))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('pegawai', ['nip' => $nip, 'grade' => (string) $grade]);
        }

        $unusedNip = substr($secondNip, 0, -1).'9';
        foreach ([$minimum - 1, $maximum + 1] as $grade) {
            $this->post(route('human-capital.employees.store'), array_replace($this->employeeData($position), [
                'nip' => $unusedNip, 'grade' => (string) $grade,
            ]))->assertSessionHasErrors('grade');
        }
        $this->post(route('human-capital.employees.store'), array_replace($this->employeeData($position), [
            'nip' => $invalidNip, 'grade' => (string) $minimum,
        ]))->assertSessionHasErrors('nip');
        $this->assertSame(2, Employee::count());
    }

    public static function employmentCategories(): array
    {
        return [
            'direksi' => ['direksi', 20, 25, '00111', '00112', '001111'],
            'branch_head' => ['branch_head', 16, 19, '001111', '001112', '00111'],
            'manager' => ['manager', 13, 16, '002111', '002112', '003111'],
            'supervisor' => ['supervisor', 8, 13, '003111', '003112', '00311'],
            'staff_engineer' => ['staff_engineer', 5, 12, '008111', '008112', '0081111'],
            'lapangan' => ['lapangan', 1, 4, '991111', '991112', '008111'],
        ];
    }

    public function test_edit_revalidates_grade_and_nip_when_position_changes(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $staff = $this->position();
        $employee = Employee::create($this->employeeData($staff));
        $manager = JobPosition::create(['kode' => 'MGR', 'nama' => 'Manager', 'kategori' => 'manager', 'status' => 'active']);
        $payload = array_replace($this->employeeData($staff), ['jabatan_id' => $manager->id]);
        $this->put(route('human-capital.employees.update', $employee), $payload)->assertSessionHasErrors(['nip', 'grade']);
        $this->assertSame($staff->id, $employee->fresh()->jabatan_id);
        $this->put(route('human-capital.employees.update', $employee), array_replace($payload, [
            'nip' => '002001', 'grade' => '13',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $employee->id, 'nip' => '002001', 'grade' => '13', 'jabatan_id' => $manager->id]);
    }

    public function test_position_category_is_required_and_unknown_categories_are_rejected(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $payload = ['kode' => 'NEW', 'nama' => 'Jabatan Baru', 'status' => 'active'];
        $this->post(route('human-capital.positions.store'), $payload)->assertSessionHasErrors('kategori');
        $this->post(route('human-capital.positions.store'), $payload + ['kategori' => 'unknown'])->assertSessionHasErrors('kategori');
        $this->post(route('human-capital.positions.store'), $payload + ['kategori' => 'manager'])->assertSessionHasNoErrors();
        $position = JobPosition::where('kode', 'NEW')->firstOrFail();
        $this->get(route('human-capital.positions.edit', $position))->assertOk()->assertSee('Kategori Jabatan');

        $position->update(['kategori' => null]);
        $this->post(route('human-capital.employees.store'), $this->employeeData($position))->assertSessionHasErrors('jabatan_id');
        $this->get(route('human-capital.employees.create'))->assertOk()->assertSee('Jabatan belum memiliki kategori');
    }

    public function test_employee_form_contains_category_specific_grade_options_and_restores_old_values(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $staff = $this->position();
        $employee = Employee::create($this->employeeData($staff));
        $response = $this->get(route('human-capital.employees.edit', $employee))->assertOk();
        $response->assertSee('id="grade" name="grade" x-model="grade"', false)
            ->assertSee('x-for="value in grades"', false)
            ->assertSee('if (!grades.includes(grade)) grade', false);
        $rule = $response->viewData('positionRules')[$staff->id];
        $this->assertSame(['5', '6', '7', '8', '9', '10', '11', '12'], $rule['grades']);
        $this->assertSame('008001', $rule['nip_example']);
        $this->withSession(['_old_input' => ['jabatan_id' => (string) $staff->id, 'grade' => '10']])
            ->get(route('human-capital.employees.edit', $employee))->assertOk()->assertSee("grade: '10'", false);
    }

    public function test_employee_seeder_is_consistent_repeatable_and_preserves_existing_data(): void
    {
        $this->seed(HumanCapitalEmployeeSeeder::class);
        $this->assertSame(16, Employee::count());
        $this->assertSame(16, JobPosition::count());
        foreach (Employee::with('jobPosition')->get() as $employee) {
            $rule = $employee->jobPosition->employmentRule();
            $this->assertContains($employee->grade, $rule['grades']);
            $this->assertMatchesRegularExpression('/^'.$rule['nip_pattern'].'$/D', $employee->nip);
        }
        $this->assertDatabaseHas('pegawai', ['nip' => '00101', 'grade' => '25']);
        $this->assertDatabaseHas('pegawai', ['nip' => '001001', 'grade' => '19']);
        $this->assertSame(0, User::count());
        Employee::where('nip', '00101')->update(['nama' => 'Nama Disunting', 'salary' => '123456.00']);
        $this->seed(HumanCapitalEmployeeSeeder::class);
        $this->assertSame(16, Employee::count());
        $this->assertSame(16, JobPosition::count());
        $this->assertDatabaseHas('pegawai', ['nip' => '00101', 'nama' => 'Nama Disunting', 'salary' => 123456]);
    }

    public function test_seeder_rolls_back_if_an_existing_position_has_a_different_category(): void
    {
        JobPosition::create(['kode' => 'MGR-HC', 'nama' => 'Existing', 'kategori' => 'supervisor', 'status' => 'active']);
        try {
            $this->seed(HumanCapitalEmployeeSeeder::class);
            $this->fail('A conflicting category must not be overwritten.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Kategori jabatan MGR-HC', $exception->getMessage());
        }
        $this->assertSame(0, Employee::count());
        $this->assertSame(1, JobPosition::count());
        $this->assertDatabaseHas('jabatan', ['kode' => 'MGR-HC', 'kategori' => 'supervisor', 'nama' => 'Existing']);
    }

    public function test_admin_and_power_admin_can_create_and_edit_branches(): void
    {
        foreach (['Admin', 'Power Admin'] as $index => $role) {
            $this->actingAs($this->userWithRole($role));
            $this->get(route('human-capital.branches.index'))->assertOk()->assertSee('E-Branch');
            $this->get(route('human-capital.branches.create'))->assertOk()->assertSee('Alamat Lokasi');
            $payload = $this->branchData('CB-'.$index);
            $this->post(route('human-capital.branches.store'), $payload + ['deleted_at' => '2026-01-01'])
                ->assertSessionHasNoErrors()->assertRedirect(route('human-capital.branches.index'));
            $branch = DB::table('cabang')->where('kode', $payload['kode'])->first();
            $this->assertSame('00123', $branch->Kode_Pos);
            $this->assertSame($payload['alamat_lokasi'], $branch->{'Alamat Lokasi'});
            $this->assertNull($branch->deleted_at);
            $this->get(route('human-capital.branches.edit', $branch->id))->assertOk()->assertSee('00123');
            $payload['nama'] = 'Cabang Diperbarui '.$index;
            $payload['kota'] = 'Bekasi';
            $this->put(route('human-capital.branches.update', $branch->id), $payload)
                ->assertSessionHasNoErrors()->assertRedirect(route('human-capital.branches.index'));
            $this->assertDatabaseHas('cabang', ['id' => $branch->id, 'nama' => $payload['nama'], 'Kota' => 'Bekasi']);
        }
        $this->assertSame(2, DB::table('cabang')->count());
    }

    public function test_branch_endpoints_reject_non_admin_roles_and_hide_navigation_link(): void
    {
        $branch = DB::table('cabang')->insertGetId([
            'kode' => 'PRIVATE', 'nama' => 'Cabang Private', 'Alamat Lokasi' => 'Alamat',
            'Provinsi' => 'Provinsi', 'Kota' => 'Kota', 'Kode_Pos' => '00123',
        ]);
        foreach (['User', 'Finance', 'Operations', 'Warehouse', 'Salesman'] as $role) {
            $this->actingAs($this->userWithRole($role));
            $this->get(route('human-capital.branches.index'))->assertForbidden();
            $this->get(route('human-capital.branches.create'))->assertForbidden();
            $this->get(route('human-capital.branches.edit', $branch))->assertForbidden();
            $this->post(route('human-capital.branches.store'), $this->branchData())->assertForbidden();
            $this->put(route('human-capital.branches.update', $branch), $this->branchData())->assertForbidden();
            $this->get(route('dashboard'))->assertOk()->assertDontSee(route('human-capital.branches.index'), false);
        }
        $this->assertSame(1, DB::table('cabang')->count());
        $this->assertDatabaseHas('cabang', ['id' => $branch, 'kode' => 'PRIVATE', 'nama' => 'Cabang Private']);
    }

    public function test_branch_validation_enforces_existing_column_limits_and_unique_codes(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $this->post(route('human-capital.branches.store'), $this->branchData())->assertSessionHasNoErrors();
        $this->post(route('human-capital.branches.store'), $this->branchData())->assertSessionHasErrors('kode');
        $this->post(route('human-capital.branches.store'), [])->assertSessionHasErrors(['kode', 'nama', 'alamat_lokasi', 'provinsi', 'kota', 'kode_pos']);
        $this->post(route('human-capital.branches.store'), array_replace($this->branchData('NEW'), [
            'alamat_lokasi' => str_repeat('a', 113), 'provinsi' => str_repeat('a', 113),
            'kota' => str_repeat('a', 113), 'kode_pos' => str_repeat('1', 113),
        ]))->assertSessionHasErrors(['alamat_lokasi', 'provinsi', 'kota', 'kode_pos']);
        $this->get(route('human-capital.branches.index', ['q' => ['invalid']]))->assertSessionHasErrors('q');
        $this->assertSame(1, DB::table('cabang')->count());
    }

    public function test_branch_search_escapes_output_and_excludes_deleted_records(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $this->post(route('human-capital.branches.store'), array_replace($this->branchData(), ['nama' => '<script>alert(1)</script>']))->assertSessionHasNoErrors();
        $id = DB::table('cabang')->where('kode', 'CB-TEST')->value('id');
        $this->get(route('human-capital.branches.index'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('human-capital.branches.index', ['q' => 'Jakarta']))->assertOk()->assertSee('CB-TEST');
        $this->get(route('human-capital.branches.index', ['q' => 'not-found-123']))->assertOk()->assertDontSee('CB-TEST')->assertSee('Cabang tidak ditemukan');
        DB::table('cabang')->where('id', $id)->update(['deleted_at' => now()]);
        $this->get(route('human-capital.branches.index'))->assertOk()->assertDontSee('CB-TEST');
        $this->get(route('human-capital.branches.edit', $id))->assertNotFound();
        $this->put(route('human-capital.branches.update', $id), $this->branchData())->assertNotFound();
        $this->get(route('human-capital.branches.edit', 99999))->assertNotFound();
        $this->get(route('human-capital.branches.edit', 'invalid'))->assertNotFound();
    }

    public function test_branches_keep_login_and_two_factor_requirements(): void
    {
        $this->get(route('human-capital.branches.index'))->assertRedirect(route('login'));
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        $this->actingAs($this->userWithRole('Admin'))->get(route('human-capital.branches.index'))->assertRedirect(route('otp.gate'));
        $this->withSession(['otp_verified' => true])->get(route('human-capital.branches.index'))->assertOk();
    }

    public function test_employee_branch_dropdown_defaults_to_head_office_and_preserves_edit_selection(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $position = $this->position();
        $this->get(route('human-capital.employees.create'))->assertOk()
            ->assertSee('name="cabang_id"', false)->assertViewHas('defaultBranch', $branches['head']->id);
        $payload = array_replace($this->employeeData($position), ['cabang_id' => $branches['palembang']->id, 'branch' => 'Forged Branch']);
        $this->post(route('human-capital.employees.store'), $payload)->assertSessionHasNoErrors();
        $employee = Employee::firstOrFail();
        $this->assertSame($branches['palembang']->id, $employee->cabang_id);
        $this->assertSame('Distoqa Palembang', $employee->branch);
        $this->get(route('human-capital.employees.edit', $employee))->assertOk()
            ->assertSee('value="'.$branches['palembang']->id.'" selected', false);
        $payload['cabang_id'] = $branches['head']->id;
        $this->put(route('human-capital.employees.update', $employee), $payload)->assertSessionHasNoErrors();
        $this->assertSame('Kantor Pusat Jakarta', $employee->fresh()->branch);
        $this->assertSame($payload['nip'], $employee->fresh()->nip);
    }

    public function test_employee_branch_validation_rejects_invalid_and_deleted_branches(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $position = $this->position();
        $payload = $this->employeeData($position);
        foreach ([null, 99999, ['invalid']] as $id) {
            $this->post(route('human-capital.employees.store'), array_replace($payload, ['cabang_id' => $id]))->assertSessionHasErrors('cabang_id');
        }
        $branches['palembang']->delete();
        $this->post(route('human-capital.employees.store'), array_replace($payload, ['cabang_id' => $branches['palembang']->id]))->assertSessionHasErrors('cabang_id');
        $employee = Employee::create($payload);
        $branches['head']->delete();
        $this->put(route('human-capital.employees.update', $employee), $payload)->assertSessionHasNoErrors();
        $this->get(route('human-capital.employees.edit', $employee))->assertOk()->assertSee('Tidak Aktif');
        $this->post(route('human-capital.employees.store'), array_replace($payload, ['nip' => '008002']))->assertSessionHasErrors('cabang_id');
        $this->assertSame(1, Employee::count());
    }

    public function test_employee_branch_filter_and_display_follow_master_renames(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $position = $this->position();
        $headEmployee = Employee::create(array_replace($this->employeeData($position), ['nama' => 'Pegawai Pusat']));
        Employee::create(array_replace($this->employeeData($position), [
            'nip' => '008002', 'nama' => 'Pegawai Palembang', 'cabang_id' => $branches['palembang']->id, 'branch' => $branches['palembang']->nama,
        ]));
        $filtered = $this->get(route('human-capital.employees.index', ['cabang_id' => $branches['head']->id]))
            ->assertOk()->assertSee('Pegawai Pusat')->assertDontSee('Pegawai Palembang');
        $this->assertSame(1, $filtered->viewData('employees')->total());
        DB::table('cabang')->where('id', $branches['head']->id)->update(['nama' => 'Kantor Pusat Baru']);
        $this->get(route('human-capital.employees.show', $headEmployee))->assertOk()->assertSee('Kantor Pusat Baru');
        $search = $this->get(route('human-capital.employees.index', ['q' => 'Kantor Pusat Baru']))->assertOk();
        $this->assertSame(1, $search->viewData('employees')->total());
        $this->get(route('human-capital.employees.index', ['cabang_id' => 99999]))->assertSessionHasErrors('cabang_id');
    }

    public function test_branch_population_creates_25_per_target_preserves_existing_data_and_is_repeatable(): void
    {
        $this->seed(HumanCapitalEmployeeSeeder::class);
        $legacyNips = Employee::pluck('nip')->all();
        $before = Employee::orderBy('nip')->get(['nip', 'nama', 'salary', 'tunjangan', 'grade', 'user_id'])->toArray();
        $branches = $this->prepareBranchPopulation();
        foreach (['001001' => 'BRH-JKT', '001002' => 'SBH-BKS'] as $nip => $code) {
            $legacy = JobPosition::create(['kode' => $code, 'nama' => 'Legacy '.$code, 'kategori' => 'branch_head', 'status' => 'active']);
            Employee::where('nip', $nip)->update(['jabatan_id' => $legacy->id]);
        }
        $positionCount = JobPosition::count();
        Employee::create(array_replace($this->employeeData($this->position()), [
            'nip' => '008005', 'nama' => 'Pegawai Existing Bali', 'cabang_id' => $branches['other']->id, 'branch' => $branches['other']->nama,
        ]));
        $positionCount++;
        $this->seed(HumanCapitalBranchEmployeeSeeder::class);
        $this->assertSame(25, $branches['head']->employees()->count());
        $this->assertSame(25, $branches['palembang']->employees()->count());
        $this->assertSame(1, $branches['other']->employees()->count());
        $this->assertSame(51, Employee::count());
        $this->assertSame(51, Employee::distinct()->count('nip'));
        $this->assertSame(16, Employee::whereIn('nip', $legacyNips)->where('cabang_id', $branches['head']->id)->count());
        $this->assertSame($before, Employee::whereIn('nip', $legacyNips)->orderBy('nip')->get(['nip', 'nama', 'salary', 'tunjangan', 'grade', 'user_id'])->toArray());
        $this->assertSame($positionCount, JobPosition::count());
        $this->assertDatabaseHas('jabatan', ['kode' => 'BRH-JKT', 'status' => 'inactive']);
        $this->assertDatabaseHas('jabatan', ['kode' => 'SBH-BKS', 'status' => 'inactive']);
        $this->assertSame('BOH', Employee::where('nip', '001001')->firstOrFail()->jobPosition->kode);
        $this->assertSame('SBOH', Employee::where('nip', '001002')->firstOrFail()->jobPosition->kode);
        foreach (Employee::with('jobPosition')->get() as $employee) {
            $rule = $employee->jobPosition->employmentRule();
            $this->assertContains($employee->grade, $rule['grades']);
            $this->assertMatchesRegularExpression('/^'.$rule['nip_pattern'].'$/D', $employee->nip);
        }
        Employee::where('email', 'hc.0001.01@example.test')->update(['salary' => '987654.00', 'nama' => 'Nama Diperbarui']);
        $this->seed(HumanCapitalBranchEmployeeSeeder::class);
        $this->assertSame(51, Employee::count());
        $this->assertDatabaseHas('pegawai', ['email' => 'hc.0001.01@example.test', 'salary' => 987654, 'nama' => 'Nama Diperbarui']);
    }

    public function test_branch_population_rolls_back_when_a_required_position_is_unavailable(): void
    {
        $this->seed(HumanCapitalEmployeeSeeder::class);
        $this->prepareBranchPopulation();
        JobPosition::where('kode', 'HHC')->update(['status' => 'inactive']);
        try {
            $this->seed(HumanCapitalBranchEmployeeSeeder::class);
            $this->fail('An unavailable position must cancel the whole seed transaction.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Jabatan HHC', $exception->getMessage());
        }
        $this->assertSame(16, Employee::count());
        $this->assertSame(16, Employee::whereNull('cabang_id')->count());
        $this->assertDatabaseHas('pegawai', ['nip' => '991004', 'branch' => 'Bekasi']);
    }

    public function test_branch_foreign_key_prevents_removing_an_assigned_branch(): void
    {
        $employee = Employee::create($this->employeeData($this->position()));
        $this->expectException(QueryException::class);
        DB::table('cabang')->where('id', $employee->cabang_id)->delete();
    }

    public function test_organization_chart_requires_branch_selection_before_loading_employees(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        Employee::create(array_replace($this->employeeData($this->position()), ['nama' => 'Pegawai Belum Dipilih']));
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get(route('human-capital.organization-chart.index'))->assertOk()
            ->assertSee('Pilih cabang untuk melihat bagan')->assertDontSee('Pegawai Belum Dipilih')
            ->assertViewHas('selectedBranch', null)->assertViewHas('employeeCount', 0);
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();
        $this->assertFalse($queries->contains(fn ($query) => str_contains($query, 'from "pegawai"')));
        $this->assertCount(0, $response->viewData('levels'));
    }

    public function test_organization_chart_follows_category_order_and_only_shows_active_selected_branch_staff(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $cases = [
            ['direksi', '00101', '25'], ['branch_head', '001001', '19'], ['manager', '002001', '16'],
            ['supervisor', '003001', '13'], ['staff_engineer', '008001', '12'], ['lapangan', '991001', '4'],
        ];
        foreach (array_reverse($cases) as [$category, $nip, $grade]) {
            $position = JobPosition::create(['kode' => 'ORG-'.$category, 'nama' => 'Jabatan '.$category, 'kategori' => $category, 'status' => 'active']);
            Employee::create(array_replace($this->employeeData($position), [
                'nip' => $nip, 'nama' => 'Pegawai '.$category, 'grade' => $grade, 'salary' => '99991888.25', 'email' => 'private-'.$category.'@example.test',
            ]));
        }
        $staff = JobPosition::where('kode', 'ORG-staff_engineer')->firstOrFail();
        Employee::create(array_replace($this->employeeData($staff), ['nip' => '008998', 'nama' => 'Pegawai Nonaktif', 'status' => 'inactive']));
        Employee::create(array_replace($this->employeeData($staff), ['nip' => '008999', 'nama' => 'Pegawai Cabang Lain', 'cabang_id' => $branches['palembang']->id]));

        $response = $this->get(route('human-capital.organization-chart.index', ['cabang_id' => $branches['head']->id]))
            ->assertOk()->assertSee('6 pegawai aktif')->assertSee('Ringkas Bagan')
            ->assertDontSee('Pegawai Nonaktif')->assertDontSee('Pegawai Cabang Lain')
            ->assertDontSee('99991888.25')->assertDontSee('private-direksi@example.test');
        $levels = $response->viewData('levels');
        $this->assertSame(['Direksi', 'Branch Head / Subbranch Head', 'Manager', 'Supervisor', 'Staff / Engineer', 'Lapangan'], $levels->pluck('label')->all());
        foreach ($levels as $level) {
            foreach ($level['positions'] as $position) {
                foreach ($position['employees'] as $employee) {
                    $this->assertArrayNotHasKey('salary', $employee->getAttributes());
                    $this->assertArrayNotHasKey('email', $employee->getAttributes());
                }
            }
        }
    }

    public function test_organization_chart_groups_multiple_staff_per_position_and_handles_missing_categories(): void
    {
        $this->actingAs($this->userWithRole('Power Admin'));
        $position = $this->position();
        $first = Employee::create($this->employeeData($position));
        Employee::create(array_replace($this->employeeData($position), ['nip' => '008002', 'nama' => 'Pegawai Kedua', 'grade' => '10']));
        $url = route('human-capital.organization-chart.index', ['cabang_id' => $first->cabang_id]);
        $levels = $this->get($url)->assertOk()->viewData('levels');
        $this->assertCount(1, $levels);
        $this->assertCount(1, $levels[0]['positions']);
        $this->assertSame('10', $levels[0]['positions'][0]['employees'][0]->grade);
        $this->assertSame(2, $levels[0]['count']);
        $position->update(['kategori' => null]);
        $this->get($url)->assertOk()->assertSee('Belum Dikategorikan')->assertViewHas('employeeCount', 2);
    }

    public function test_organization_chart_validates_branches_and_handles_empty_branches(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $this->get(route('human-capital.organization-chart.index', ['cabang_id' => $branches['head']->id]))
            ->assertOk()->assertSee('Belum ada pegawai aktif di Kantor Pusat Jakarta')->assertViewHas('employeeCount', 0);
        foreach ([99999, 'invalid', ['invalid']] as $id) {
            $this->get(route('human-capital.organization-chart.index', ['cabang_id' => $id]))->assertSessionHasErrors('cabang_id');
        }
        $branches['palembang']->delete();
        $this->get(route('human-capital.organization-chart.index', ['cabang_id' => $branches['palembang']->id]))->assertSessionHasErrors('cabang_id');
    }

    public function test_organization_chart_escapes_employee_position_and_branch_names(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $position = $this->position();
        $position->update(['nama' => '<script>position()</script>']);
        $employee = Employee::create(array_replace($this->employeeData($position), ['nama' => '<script>employee()</script>']));
        DB::table('cabang')->where('id', $employee->cabang_id)->update(['nama' => '<script>branch()</script>']);
        $this->get(route('human-capital.organization-chart.index', ['cabang_id' => $employee->cabang_id]))->assertOk()
            ->assertSee('&lt;script&gt;employee()', false)->assertSee('&lt;script&gt;position()', false)->assertSee('&lt;script&gt;branch()', false)
            ->assertDontSee('<script>employee()', false)->assertDontSee('<script>position()', false)->assertDontSee('<script>branch()', false);
    }

    public function test_organization_chart_enforces_role_login_and_otp_requirements(): void
    {
        $url = route('human-capital.organization-chart.index');
        $this->get($url)->assertRedirect(route('login'));
        foreach (['User', 'Finance', 'Operations', 'Warehouse', 'Salesman'] as $role) {
            $this->actingAs($this->userWithRole($role))->get($url)->assertForbidden();
            $this->get(route('dashboard'))->assertOk()->assertDontSee($url, false);
        }
        foreach (['Admin', 'Power Admin'] as $role) {
            $this->actingAs($this->userWithRole($role))->get($url)->assertOk()->assertSee('Struktur Organisasi');
            $this->get(route('dashboard'))->assertOk()->assertSee($url, false);
        }
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        $this->get($url)->assertRedirect(route('otp.gate'));
        $this->withSession(['otp_verified' => true])->get($url)->assertOk();
    }

    public function test_position_coverage_fills_every_active_job_per_target_branch_and_preserves_existing_staff(): void
    {
        $branches = $this->prepareBranchPopulation();
        foreach (JobPosition::EMPLOYMENT_CATEGORIES as $category => $rule) {
            JobPosition::create(['kode' => 'COVER-'.$category, 'nama' => 'Jabatan '.$category, 'kategori' => $category, 'status' => 'active']);
        }
        $inactive = JobPosition::create(['kode' => 'CLOSED', 'nama' => 'Jabatan Tidak Aktif', 'kategori' => 'manager', 'status' => 'inactive']);
        $staff = JobPosition::where('kode', 'EIT')->firstOrFail();
        $existing = Employee::create(array_replace($this->employeeData($staff), ['nama' => 'Pegawai Existing', 'salary' => '7654321.00']));
        $inactiveEmployee = Employee::create(array_replace($this->employeeData($staff), ['nip' => '008002', 'cabang_id' => $branches['palembang']->id, 'status' => 'inactive']));
        $other = Employee::create(array_replace($this->employeeData($staff), ['nip' => '008003', 'nama' => 'Pegawai Bali', 'cabang_id' => $branches['other']->id]));
        $before = Employee::orderBy('nip')->get()->toArray();
        $positionCount = JobPosition::count();
        $activePositionIds = JobPosition::where('status', 'active')->pluck('id')->sort()->values()->all();

        $this->seed(HumanCapitalPositionCoverageSeeder::class);
        foreach (['head', 'palembang'] as $key) {
            $filled = $branches[$key]->employees()->where('status', 'active')->pluck('jabatan_id')->unique()->sort()->values()->all();
            $this->assertSame($activePositionIds, $filled);
        }
        $this->assertSame($before, Employee::whereIn('id', [$existing->id, $inactiveEmployee->id, $other->id])->orderBy('nip')->get()->toArray());
        $this->assertSame(1, $branches['other']->employees()->count());
        $this->assertSame(0, $inactive->employees()->count());
        $this->assertSame($positionCount, JobPosition::count());
        $this->assertSame(Employee::count(), Employee::distinct()->count('nip'));
        foreach (Employee::with('jobPosition')->where('email', 'like', 'hc.coverage.%')->get() as $employee) {
            $rule = $employee->jobPosition->employmentRule();
            $this->assertContains($employee->grade, $rule['grades']);
            $this->assertMatchesRegularExpression('/^'.$rule['nip_pattern'].'$/D', $employee->nip);
            $this->assertSame('0.00', $employee->salary);
        }
        $after = Employee::orderBy('nip')->get()->toArray();
        $this->seed(HumanCapitalPositionCoverageSeeder::class);
        $this->assertSame($after, Employee::orderBy('nip')->get()->toArray());
    }

    public function test_position_coverage_rolls_back_for_missing_categories_or_missing_target_branches(): void
    {
        $branches = $this->prepareBranchPopulation();
        $invalid = JobPosition::create(['kode' => 'NO-CATEGORY', 'nama' => 'Belum Dikategorikan', 'status' => 'active']);
        try {
            $this->seed(HumanCapitalPositionCoverageSeeder::class);
            $this->fail('An uncategorized active job must cancel seeding.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('NO-CATEGORY', $exception->getMessage());
        }
        $this->assertSame(0, Employee::count());
        $invalid->update(['status' => 'inactive']);
        $branches['palembang']->delete();
        try {
            $this->seed(HumanCapitalPositionCoverageSeeder::class);
            $this->fail('A missing target branch must cancel seeding.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('0021', $exception->getMessage());
        }
        $this->assertSame(0, Employee::count());
    }

    public function test_transfer_options_follow_rotation_grade_and_category_without_exposing_salary(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $url = route('human-capital.transfers.options');
        $response = $this->getJson($url.'?'.http_build_query(['pegawai_id' => $employee->id, 'jenis' => 'rotasi']))
            ->assertOk()->assertJsonPath('grades', ['8'])->assertJsonPath('selected_grade', '8')
            ->assertJsonPath('source.cabang_id', (string) $branches['head']->id)
            ->assertDontSee('5500000.25')->assertDontSee('salary')->assertDontSee('tunjangan');
        $this->assertNotEmpty($response->json('positions'));
        foreach ($response->json('positions') as $position) {
            $this->assertSame('staff_engineer', $position['kategori']);
        }
        $this->assertSame(64, strlen($response->json('snapshot')));
        $this->getJson($url.'?'.http_build_query(['pegawai_id' => $employee->id, 'jenis' => 'vertikal']))
            ->assertOk()->assertJsonPath('grades', [])->assertJsonPath('source.grade', '8');
        $this->assertSame(0, EmployeeTransfer::count());
        $this->get(route('human-capital.transfers.create'))->assertOk()->assertSee('1. Jenis Mutasi')->assertSee('2. Nama Pegawai');
    }

    public function test_transfer_rotation_updates_branch_and_job_preserves_pay_and_records_history(): void
    {
        $actor = $this->userWithRole('Admin');
        $this->actingAs($actor);
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $payload = $this->transferData($employee, $branches['palembang'], JobPosition::where('kode', 'EIT')->firstOrFail());
        $this->post(route('human-capital.transfers.store'), $payload + ['salary' => '1', 'tunjangan' => '2', 'diproses_oleh' => 99999])
            ->assertSessionHasNoErrors()->assertRedirect(route('human-capital.transfers.index'));
        $employee->refresh();
        $this->assertSame('008001', $employee->nip);
        $this->assertSame('8', $employee->grade);
        $this->assertSame($branches['palembang']->id, $employee->cabang_id);
        $this->assertSame('Distoqa Palembang', $employee->branch);
        $this->assertSame('5500000.25', $employee->salary);
        $this->assertSame('500000.00', $employee->tunjangan);
        $this->assertDatabaseHas('mutasi_pegawai', [
            'pegawai_id' => $employee->id, 'jenis' => 'rotasi', 'arah' => null, 'nip_lama' => '008001', 'nip_baru' => '008001',
            'cabang_asal_id' => $branches['head']->id, 'cabang_tujuan_id' => $branches['palembang']->id,
            'grade_asal' => 8, 'grade_tujuan' => 8, 'diproses_oleh' => $actor->id,
        ]);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasErrors('pegawai_id');
        $this->assertSame(1, EmployeeTransfer::count());
        $this->get(route('human-capital.employees.show', $employee))->assertOk()->assertSee('Lihat riwayat mutasi')->assertDontSee('Hapus Pegawai');
        $this->delete(route('human-capital.employees.destroy', $employee))->assertSessionHas('error');
        $this->assertDatabaseHas('pegawai', ['id' => $employee->id]);
    }

    public function test_transfer_promotion_and_demotion_change_nip_and_never_reuse_historical_nips(): void
    {
        $this->actingAs($this->userWithRole('Power Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $supervisor = JobPosition::where('kode', 'SPV-IT')->firstOrFail();
        $payload = array_replace($this->transferData($employee, $branches['palembang'], $supervisor), [
            'jenis' => 'vertikal', 'arah' => 'naik', 'grade_tujuan' => '10',
        ]);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasNoErrors();
        $employee->refresh();
        $this->assertSame('003001', $employee->nip);
        $this->assertSame('10', $employee->grade);
        $this->assertDatabaseHas('mutasi_pegawai', ['nip_lama' => '008001', 'nip_baru' => '003001', 'arah' => 'naik']);
        $staff = JobPosition::where('kode', 'EIT')->firstOrFail();
        $payload = array_replace($this->transferData($employee, $branches['head'], $staff), [
            'jenis' => 'vertikal', 'arah' => 'turun', 'grade_tujuan' => '8',
        ]);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame('008002', $employee->fresh()->nip);
        $this->assertSame('5500000.25', $employee->fresh()->salary);
        $this->assertSame(2, EmployeeTransfer::count());
        $history = $this->get(route('human-capital.transfers.index', ['pegawai_id' => $employee->id]))->assertOk();
        $this->assertSame(2, $history->viewData('transfers')->total());
    }

    public function test_transfer_same_category_vertical_keeps_nip_and_rotation_cannot_change_grade_or_category(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $staff = JobPosition::where('kode', 'EIT')->firstOrFail();
        $payload = $this->transferData($employee, $branches['palembang'], $staff);
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['grade_tujuan' => '9']))->assertSessionHasErrors('jabatan_tujuan_id');
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['jabatan_tujuan_id' => JobPosition::where('kode', 'SPV-IT')->value('id')]))->assertSessionHasErrors('jabatan_tujuan_id');
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['jenis' => 'vertikal', 'arah' => 'naik', 'grade_tujuan' => '9']))->assertSessionHasNoErrors();
        $this->assertSame('008001', $employee->fresh()->nip);
        $this->assertSame('9', $employee->fresh()->grade);
        $this->assertSame(1, EmployeeTransfer::count());
    }

    public function test_transfer_vertical_enforces_numeric_direction_category_level_and_grade_range(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create(array_replace($this->employeeData($this->position()), ['grade' => '12']));
        $supervisor = JobPosition::where('kode', 'SPV-IT')->firstOrFail();
        $base = array_replace($this->transferData($employee, $branches['palembang'], $supervisor), ['jenis' => 'vertikal']);
        foreach ([
            ['arah' => 'naik', 'grade_tujuan' => '11'],
            ['arah' => 'naik', 'grade_tujuan' => '12'],
            ['arah' => 'turun', 'grade_tujuan' => '10'],
            ['arah' => 'naik', 'grade_tujuan' => '14'],
        ] as $invalid) {
            $this->post(route('human-capital.transfers.store'), array_replace($base, $invalid))->assertSessionHasErrors('jabatan_tujuan_id');
        }
        $supervisorEmployee = Employee::create(array_replace($this->employeeData($supervisor), ['nip' => '003001', 'grade' => '8']));
        $staff = JobPosition::where('kode', 'EIT')->firstOrFail();
        $this->post(route('human-capital.transfers.store'), array_replace($this->transferData($supervisorEmployee, $branches['palembang'], $staff), [
            'jenis' => 'vertikal', 'arah' => 'naik', 'grade_tujuan' => '10',
        ]))->assertSessionHasErrors('jabatan_tujuan_id');
        $this->assertSame(0, EmployeeTransfer::count());
    }

    public function test_transfer_rejects_same_deleted_branch_inactive_job_or_inactive_employee(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $target = JobPosition::where('kode', 'EIT')->firstOrFail();
        $payload = $this->transferData($employee, $branches['palembang'], $target);
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['cabang_tujuan_id' => $branches['head']->id]))->assertSessionHasErrors('cabang_tujuan_id');
        $branches['palembang']->delete();
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasErrors('cabang_tujuan_id');
        $payload['cabang_tujuan_id'] = $branches['other']->id;
        $target->update(['status' => 'inactive']);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasErrors('jabatan_tujuan_id');
        $target->update(['status' => 'active']);
        $employee->update(['status' => 'inactive']);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasErrors('pegawai_id');
        $this->getJson(route('human-capital.transfers.options', ['pegawai_id' => $employee->id, 'jenis' => 'rotasi']))->assertUnprocessable();
        $this->assertSame(0, EmployeeTransfer::count());
    }

    public function test_transfer_rejects_stale_employee_snapshot_and_missing_vertical_direction(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $payload = $this->transferData($employee, $branches['palembang'], JobPosition::where('kode', 'EIT')->firstOrFail());
        $this->post(route('human-capital.transfers.store'), array_replace($payload, ['jenis' => 'vertikal']))->assertSessionHasErrors('arah');
        $employee->update(['grade' => '9']);
        $this->post(route('human-capital.transfers.store'), $payload)->assertSessionHasErrors('pegawai_id');
        $this->assertSame(0, EmployeeTransfer::count());
        $this->assertSame($branches['head']->id, $employee->fresh()->cabang_id);
    }

    public function test_transfer_history_keeps_original_names_and_escapes_notes(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $source = $this->position();
        $employee = Employee::create($this->employeeData($source));
        $target = JobPosition::where('kode', 'EIT')->firstOrFail();
        $this->post(route('human-capital.transfers.store'), $this->transferData($employee, $branches['palembang'], $target))
            ->assertSessionHasNoErrors();
        $record = EmployeeTransfer::firstOrFail();
        $record->update(['alasan' => '<script>alert(1)</script>']);
        $employee->update(['nama' => 'Nama Baru']);
        $source->update(['nama' => 'Jabatan Baru']);
        DB::table('cabang')->where('id', $branches['head']->id)->update(['nama' => 'Cabang Baru']);
        $this->get(route('human-capital.transfers.index', ['q' => '008001']))->assertOk()
            ->assertSee('Pegawai HC')->assertSee('HC Officer')->assertSee('Kantor Pusat Jakarta')
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('human-capital.transfers.index', ['q' => ['invalid']]))->assertSessionHasErrors('q');
    }

    public function test_transfer_nip_exhaustion_leaves_employee_and_history_unchanged(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $director = JobPosition::create(['kode' => 'DIRECTOR', 'nama' => 'Direktur', 'kategori' => 'direksi', 'status' => 'active']);
        for ($number = 1; $number <= 99; $number++) {
            DB::table('pegawai')->insert([
                'nip' => '001'.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'nama' => 'Pegawai Direktur',
                'jabatan_id' => $director->id, 'cabang_id' => $branches['head']->id, 'grade' => '20', 'tanggal_masuk' => '2026-01-01',
            ]);
        }
        $this->post(route('human-capital.transfers.store'), array_replace($this->transferData($employee, $branches['palembang'], $director), [
            'jenis' => 'vertikal', 'arah' => 'naik', 'grade_tujuan' => '20',
        ]))->assertSessionHasErrors('jabatan_tujuan_id');
        $this->assertSame('008001', $employee->fresh()->nip);
        $this->assertSame($branches['head']->id, $employee->fresh()->cabang_id);
        $this->assertSame(0, EmployeeTransfer::count());
    }

    public function test_transfer_menu_and_options_enforce_roles_login_and_otp(): void
    {
        $this->get(route('human-capital.transfers.index'))->assertRedirect(route('login'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $payload = $this->transferData($employee, $branches['palembang'], JobPosition::where('kode', 'EIT')->firstOrFail());
        foreach (['User', 'Finance', 'Operations', 'Warehouse', 'Salesman'] as $role) {
            $this->actingAs($this->userWithRole($role));
            $this->get(route('human-capital.transfers.index'))->assertForbidden();
            $this->get(route('human-capital.transfers.create'))->assertForbidden();
            $this->getJson(route('human-capital.transfers.options', ['pegawai_id' => $employee->id, 'jenis' => 'rotasi']))->assertForbidden();
            $this->post(route('human-capital.transfers.store'), $payload)->assertForbidden();
            $this->get(route('dashboard'))->assertOk()->assertDontSee(route('human-capital.transfers.index'), false);
        }
        foreach (['Admin', 'Power Admin'] as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('human-capital.transfers.index'))->assertOk();
            $this->get(route('dashboard'))->assertOk()->assertSee(route('human-capital.transfers.index'), false);
        }
        $this->withMiddleware(EnsureTwoFactorEnabled::class);
        $this->getJson(route('human-capital.transfers.options', ['pegawai_id' => $employee->id, 'jenis' => 'rotasi']))->assertRedirect(route('otp.gate'));
        $this->withSession(['otp_verified' => true])->get(route('human-capital.transfers.create'))->assertOk();
        $this->assertSame(0, EmployeeTransfer::count());
    }

    public function test_transfer_rolls_back_history_when_employee_update_fails(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $branches = $this->prepareBranchPopulation();
        $employee = Employee::create($this->employeeData($this->position()));
        $payload = $this->transferData($employee, $branches['palembang'], JobPosition::where('kode', 'EIT')->firstOrFail());
        DB::unprepared("CREATE TRIGGER reject_test_transfer BEFORE UPDATE ON pegawai BEGIN SELECT RAISE(ABORT, 'Simulated employee update failure'); END");
        $this->withoutExceptionHandling();
        try {
            $this->post(route('human-capital.transfers.store'), $payload);
            $this->fail('A failed employee update must roll back its history record.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Simulated employee update failure', $exception->getMessage());
        }
        $this->assertSame(0, EmployeeTransfer::count());
        $this->assertSame('008001', $employee->fresh()->nip);
        $this->assertSame($branches['head']->id, $employee->fresh()->cabang_id);
        $this->assertSame('5500000.25', $employee->fresh()->salary);
    }

    private function transferData(Employee $employee, Branch $branch, JobPosition $position): array
    {
        $employee->load('jobPosition');

        return [
            'pegawai_id' => $employee->id, 'jenis' => 'rotasi', 'cabang_tujuan_id' => $branch->id,
            'jabatan_tujuan_id' => $position->id, 'grade_tujuan' => $employee->grade,
            'snapshot' => EmployeeTransfer::sourceState($employee), 'alasan' => 'Penyesuaian penempatan kerja',
        ];
    }

    private function prepareBranchPopulation(): array
    {
        $branches = [];
        foreach ([
            'head' => ['0001', 'Kantor Pusat Jakarta', 'Jakarta'],
            'palembang' => ['0021', 'Distoqa Palembang', 'Palembang'],
            'other' => ['0031', 'Distoqa Bali', 'Bali'],
        ] as $key => [$code, $name, $city]) {
            $id = DB::table('cabang')->where('kode', $code)->value('id') ?? DB::table('cabang')->insertGetId([
                'kode' => $code, 'nama' => $name, 'Alamat Lokasi' => 'Alamat Contoh',
                'Provinsi' => $city, 'Kota' => $city, 'Kode_Pos' => '00123',
            ]);
            $branches[$key] = Branch::findOrFail($id);
        }
        foreach ([
            'manager' => ['HHC', 'MIT', 'MRFBR', 'MO', 'MFOS', 'MFOP'],
            'supervisor' => ['SPV-IT', 'SPV-FP', 'SPV-FS', 'SPV-OW'],
            'staff_engineer' => ['EIT', 'STIT', 'STBF', 'STHC', 'STO', 'STBR', 'STSATO'],
            'lapangan' => ['FO', 'WM', 'DRV', 'FS', 'SLM', 'FP'],
            'branch_head' => ['BOH', 'ABOH', 'SBOH'],
        ] as $category => $codes) {
            foreach ($codes as $code) {
                JobPosition::firstOrCreate(['kode' => $code], ['nama' => 'Jabatan '.$code, 'kategori' => $category, 'status' => 'active']);
            }
        }

        return $branches;
    }

    private function branchData(string $code = 'CB-TEST'): array
    {
        return [
            'kode' => $code, 'nama' => 'Cabang Jakarta', 'alamat_lokasi' => 'Jalan Contoh No. 1',
            'provinsi' => 'DKI Jakarta', 'kota' => 'Jakarta', 'kode_pos' => '00123',
        ];
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create([
            'username' => 'hc_'.strtolower(Str::random(12)),
            'role_id' => Role::where('name', $role)->value('id'),
            'two_factor_secret' => encrypt('hc-test-only'),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function userInBranch(string $role, int $branchId): User
    {
        $user = $this->userWithRole($role);
        $user->forceFill(['cabang_id' => $branchId])->save();

        return $user;
    }

    private function position(): JobPosition
    {
        return JobPosition::create(['kode' => 'HC-01', 'nama' => 'HC Officer', 'kategori' => 'staff_engineer', 'status' => 'active']);
    }

    private function employeeData(JobPosition $position): array
    {
        $branch = DB::table('cabang')->where('kode', '0001')->first();
        $branchId = $branch?->id ?? DB::table('cabang')->insertGetId([
            'kode' => '0001', 'nama' => 'Kantor Pusat Jakarta', 'Alamat Lokasi' => 'Alamat Contoh',
            'Provinsi' => 'Jakarta', 'Kota' => 'Jakarta', 'Kode_Pos' => '00123',
        ]);

        return [
            'nip' => '008001', 'nama' => 'Pegawai HC', 'jabatan_id' => $position->id, 'grade' => '8',
            'cabang_id' => $branchId, 'branch' => 'Kantor Pusat Jakarta',
            'tanggal_masuk' => '2026-01-01', 'salary' => '5500000.25', 'tunjangan' => '500000.00', 'status' => 'active',
        ];
    }
}
