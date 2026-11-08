<?php

namespace Tests\Feature;

use App\Actions\Jetstream\AddTeamMember;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        $this->withoutMiddleware(EnsureTwoFactorEnabled::class);
        $this->withoutVite();
    }

    public function test_power_admin_can_create_and_update_users_without_exposing_passwords(): void
    {
        $this->actingAs($this->userWithRole('Power Admin'));
        $role = Role::where('name', 'User')->firstOrFail();
        $this->post(route('human-capital.users.store'), [
            'name' => 'HC Test', 'username' => ' HC_TEST ', 'email' => 'hc@example.test',
            'role_id' => $role->id, 'password' => 'SecureTest123!', 'password_confirmation' => 'SecureTest123!',
        ])->assertRedirect(route('human-capital.users.index'))->assertSessionHasNoErrors();

        $user = User::where('username', 'hc_test')->firstOrFail();
        $this->assertTrue(Hash::check('SecureTest123!', $user->password));
        $this->assertSame($role->id, $user->role_id);
        $this->assertSame(1, $user->ownedTeams()->count());
        $passwordHash = $user->password;
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->put(route('human-capital.users.update', $user), [
            'name' => 'Updated User', 'username' => $user->username, 'email' => 'updated@example.test',
            'role_id' => $role->id, 'password' => '', 'password_confirmation' => '', 'two_factor_secret' => 'ignored',
        ])->assertSessionHasNoErrors()->assertRedirect(route('human-capital.users.index'));

        $this->assertSame($passwordHash, $user->fresh()->password);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->get(route('human-capital.users.index'))->assertOk()->assertSee('Updated User')->assertDontSee($passwordHash);
        $this->get(route('human-capital.users.edit', $user))->assertOk()->assertDontSee($passwordHash);

        $this->put(route('human-capital.users.update', $user), [
            'name' => $user->name, 'username' => $user->username, 'email' => $user->fresh()->email,
            'role_id' => $role->id, 'password' => 'ChangedTest123!', 'password_confirmation' => 'ChangedTest123!',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('ChangedTest123!', $user->fresh()->password));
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
            'kode' => 'HC-01', 'nama' => 'HC Officer', 'deskripsi' => 'Administrasi SDM',
            'tanggung_jawab' => 'Kelola data pegawai', 'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect(route('human-capital.positions.index'));
        $position = JobPosition::firstOrFail();
        $this->put(route('human-capital.positions.update', $position), [
            'kode' => 'HC-01', 'nama' => 'HC Specialist', 'status' => 'active',
        ])->assertSessionHasNoErrors();
        $linkedUser = $this->userWithRole('User');
        $payload = $this->employeeData($position) + ['user_id' => $linkedUser->id, 'grade' => 'G2', 'branch' => 'Jakarta'];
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
        $owner = $this->userWithRole('User');
        $team = $owner->ownedTeams()->create(['name' => 'HC Team', 'personal_team' => false]);
        $powerAdmin = $this->userWithRole('Power Admin');
        $this->assertTrue($powerAdmin->can('update', $team));
        $this->assertTrue($owner->can('update', $team));
        $this->assertFalse($this->userWithRole('Admin')->can('update', $team));
        $this->actingAs($powerAdmin)->get(route('human-capital.users.index'))->assertOk()->assertSee('HC Team')->assertSee(route('teams.show', $team), false);
        $this->get(route('teams.show', $team))->assertOk()->assertSee('HC Team');
        $member = $this->userWithRole('User');
        app(AddTeamMember::class)->add($powerAdmin, $team, $member->email, 'user');
        $this->assertDatabaseHas('team_user', ['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'user']);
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

    private function position(): JobPosition
    {
        return JobPosition::create(['kode' => 'HC-01', 'nama' => 'HC Officer', 'status' => 'active']);
    }

    private function employeeData(JobPosition $position): array
    {
        return [
            'nip' => 'EMP-001', 'nama' => 'Pegawai HC', 'jabatan_id' => $position->id,
            'tanggal_masuk' => '2026-01-01', 'salary' => '5500000.25', 'tunjangan' => '500000.00', 'status' => 'active',
        ];
    }
}
