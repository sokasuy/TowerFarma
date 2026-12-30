<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['superuser', 'admin', 'kasir'] as $rolename) {
            Role::create(['rolename' => $rolename]);
        }
    }

    public function test_only_superusers_and_admins_can_open_user_management(): void
    {
        $this->actingAs(User::factory()->superuser()->create())->get(route('users.index'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('roles.index'))->assertOk();

        $cashier = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($cashier)->get(route('users.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('users.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('roles.store'), ['rolename' => 'x'])->assertForbidden();
    }

    public function test_an_admin_can_add_an_active_user(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), [
                'name' => 'Budi',
                'email' => 'Budi@Example.com',
                'role' => 'kasir',
                'startdate' => User::today(),
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'budi@example.com')->sole();
        $this->assertSame('kasir', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password-baru', $user->password));
    }

    public function test_an_admin_can_not_grant_the_superuser_role(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('users.update', $target), ['name' => 'A', 'email' => $target->email, 'startdate' => '2000-01-01', 'role' => 'superuser'])
            ->assertSessionHasErrors('role');

        $this->assertNull($target->refresh()->role);
    }

    public function test_an_admin_can_not_touch_a_superuser(): void
    {
        $admin = User::factory()->admin()->create();
        $superuser = User::factory()->superuser()->create();
        $this->actingAs($admin);

        $this->put(route('users.update', $superuser), [])->assertForbidden();
        $this->put(route('users.password', $superuser), [
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertForbidden();
        $this->patch(route('users.status', $superuser), ['is_active' => false])->assertForbidden();

        $this->assertTrue($superuser->refresh()->is_active);
        $this->assertTrue(Hash::check('password', $superuser->password));
    }

    public function test_an_admin_can_not_touch_another_admin(): void
    {
        $other = User::factory()->admin()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('users.edit', $other))->assertForbidden();
        $this->put(route('users.update', $other), [])->assertForbidden();
        $this->put(route('users.password', $other), [
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertForbidden();
        $this->patch(route('users.status', $other), ['is_active' => false])->assertForbidden();

        $this->assertTrue($other->refresh()->is_active);
        $this->assertTrue(Hash::check('password', $other->password));
    }

    public function test_an_admin_can_not_grant_the_admin_role(): void
    {
        $target = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('users.update', $target), ['name' => 'A', 'email' => $target->email, 'startdate' => '2000-01-01', 'role' => 'admin'])
            ->assertSessionHasErrors('role');

        $this->assertNull($target->refresh()->role);
    }

    public function test_an_admin_keeps_their_role_when_editing_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(route('users.edit', $admin))->assertOk()->assertSee('value="admin" selected', false);
        $this->put(route('users.update', $admin), ['name' => 'Baru', 'email' => $admin->email, 'startdate' => '2000-01-01', 'role' => 'admin'])
            ->assertSessionHasNoErrors();

        $this->assertSame('admin', $admin->refresh()->role);
    }

    public function test_a_superuser_can_manage_an_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->superuser()->create())
            ->put(route('users.password', $admin), [
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password-baru', $admin->refresh()->password));
    }

    public function test_the_last_superuser_can_not_be_demoted_or_deleted(): void
    {
        $superuser = User::factory()->superuser()->create();
        $this->actingAs($superuser);

        $this->put(route('users.update', $superuser), ['name' => 'A', 'email' => $superuser->email, 'startdate' => '2000-01-01', 'role' => 'admin'])
            ->assertSessionHasErrors('role');
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');

        $this->assertSame('superuser', $superuser->refresh()->role);
    }

    public function test_users_can_not_deactivate_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('users.status', $admin), ['is_active' => false])->assertForbidden();

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_deactivating_a_user_ends_their_sessions(): void
    {
        $target = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'lama', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('users.status', $target), ['is_active' => false]);

        $this->assertFalse($target->refresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'lama']);
    }

    public function test_inactive_users_can_not_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_an_inactive_user_with_a_running_session_is_logged_out(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_admin_can_change_a_users_password(): void
    {
        $target = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.password', $target), [
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password-baru', $target->refresh()->password));
    }

    public function test_roles_are_added_to_msrole_once(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Sari']);
        $this->actingAs($admin);

        $this->post(route('roles.store'), ['rolename' => 'apoteker'])->assertRedirect(route('roles.index'));
        $this->post(route('roles.store'), ['rolename' => 'Apoteker'])->assertSessionHasErrors('rolename');

        $this->assertDatabaseHas('msrole', ['rolename' => 'apoteker', 'superid' => 'Sari']);
        $this->assertDatabaseCount('msrole', 4);
    }

    public function test_the_administration_menu_is_hidden_from_other_roles(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Administrasi')
            ->assertDontSee(url('users'));
    }

    public function test_the_administration_menu_is_shown_to_admins(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertSee('Administrasi')
            ->assertSee(url('users'))
            ->assertDontSee(url('master-form-list'));
    }

    public function test_user_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['name' => 'Kasir Satu']);
        $this->actingAs($admin);

        $this->get(route('users.index', ['search' => 'kasir']))->assertOk()->assertSee('Kasir Satu');
        $this->get(route('users.create'))->assertOk();
        $this->get(route('users.edit', $target))->assertOk()->assertSee('Ganti password');
    }

    public function test_an_array_role_name_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('roles.store'), ['rolename' => ['x']])
            ->assertSessionHasErrors('rolename');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
