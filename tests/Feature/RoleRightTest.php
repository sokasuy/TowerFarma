<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\FormList;
use App\Models\Role;
use App\Models\RoleRight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleRightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['superuser', 'admin', 'kasir'] as $rolename) {
            Role::create(['rolename' => $rolename]);
        }
    }

    public function test_a_role_without_a_right_can_not_open_a_form(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        foreach (['generals.index', 'branches.index', 'users.index', 'role-rights.index', 'form-lists.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_superuser_needs_no_rights_rows(): void
    {
        DB::table('msroleright')->delete();
        $this->actingAs(User::factory()->superuser()->create());

        foreach (['employees.index', 'branches.index', 'role-rights.create', 'form-lists.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_list_and_edit_pages_render(): void
    {
        $superuser = User::factory()->superuser()->create();
        $branch = Branch::create(['kodecabang' => 'MAIN', 'namacabang' => 'UTAMA', 'startdate' => '2000-01-01', 'userid' => 'x']);
        $this->actingAs($superuser);

        foreach ([
            route('branches.index'), route('branches.edit', $branch), route('branches.create'),
            route('role-rights.index'), route('role-rights.edit', RoleRight::query()->firstOrFail()),
            route('form-lists.index'), route('form-lists.edit', FormList::query()->firstOrFail()),
            route('users.index'), route('users.create'), route('users.edit', $superuser),
            route('roles.index'), route('dashboard'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_read_only_role_can_look_but_not_write(): void
    {
        RoleRight::create(['role' => 'kasir', 'formname' => 'FormMasterGeneral', 'melihat' => true]);
        DB::table('msgeneralcategorylist')->insert(['kategori' => 'agama', 'locked' => false]);
        DB::table('msgeneral')->insert(['rid' => 1, 'kategori' => 'agama', 'keterangan' => 'ISLAM']);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('generals.index'))->assertOk()->assertSee('Lihat')->assertDontSee('Tambah data');
        $this->get(route('generals.edit', 1))->assertOk()->assertDontSee('Simpan');
        $this->get(route('generals.create'))->assertForbidden();
        $this->post(route('generals.store'), [])->assertForbidden();
        $this->put(route('generals.update', 1), [])->assertForbidden();
    }

    public function test_a_granted_role_can_use_user_management_but_not_touch_itself_or_admins(): void
    {
        RoleRight::create(['role' => 'kasir', 'formname' => 'FormMasterUser', 'melihat' => true, 'memperbaharui' => true]);
        $cashier = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($cashier);

        $this->get(route('users.index'))->assertOk();
        $this->get(route('users.edit', User::factory()->admin()->create()))->assertForbidden();
        $this->put(route('users.update', $cashier), [
            'name' => $cashier->name, 'email' => $cashier->email, 'role' => null, 'startdate' => '2000-01-01',
        ])->assertSessionHasErrors('role');
    }

    public function test_ticking_any_right_also_grants_viewing_and_duplicates_are_rejected(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $input = ['role' => 'kasir', 'formname' => 'FormMasterCabang', 'menambah' => '1'];

        $this->post(route('role-rights.store'), $input)->assertRedirect(route('role-rights.index'));
        $this->assertDatabaseHas('msroleright', ['role' => 'kasir', 'melihat' => true, 'menambah' => true, 'menghapus' => false]);

        $this->post(route('role-rights.store'), $input)->assertSessionHasErrors('formname');
    }

    public function test_a_non_superuser_can_not_raise_its_own_or_admin_rights(): void
    {
        RoleRight::create(['role' => 'kasir', 'formname' => 'FormMasterRoleRight', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $adminRight = RoleRight::where(['role' => 'admin', 'formname' => 'FormMasterUser'])->sole();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        foreach (['kasir', 'admin', 'superuser'] as $role) {
            $this->post(route('role-rights.store'), ['role' => $role, 'formname' => 'FormMasterUser', 'melihat' => '1'])
                ->assertSessionHasErrors('role');
        }

        $this->put(route('role-rights.update', $adminRight), [])->assertForbidden();
    }

    public function test_form_names_are_unique_and_kept_as_typed(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $input = ['formname' => 'FormMasterContoh', 'displayname' => 'form master contoh', 'groupmenucode' => 'mnGroupInventory', 'menucode' => 'mnMasterContoh'];

        $this->post(route('form-lists.store'), $input)->assertRedirect(route('form-lists.index'));
        $this->assertDatabaseHas('msformlist', ['formname' => 'FormMasterContoh', 'displayname' => 'FORM MASTER CONTOH']);

        $this->post(route('form-lists.store'), [...$input, 'formname' => 'Formmastercontoh'])->assertSessionHasErrors('formname');

        $form = FormList::where('formname', 'FormMasterContoh')->sole();
        $this->put(route('form-lists.update', $form), [...$input, 'formname' => 'FormLain'])->assertRedirect();
        $this->assertSame('FormMasterContoh', $form->refresh()->formname);
    }
}
