<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = ['kodecabang' => 'MAIN', 'kodegudang' => 'b', 'namagudang' => 'gudang b'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['MAIN', 'DUA'] as $code) {
            DB::table('msbranch')->insert(['kodecabang' => $code, 'namacabang' => "CABANG {$code}", 'startdate' => '2000-01-01', 'userid' => 'x']);
        }
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterGudang', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    private function warehouse(string $branch = 'MAIN', string $code = 'A'): Warehouse
    {
        return Warehouse::create(['kodecabang' => $branch, 'kodegudang' => $code, 'namagudang' => "GUDANG {$code}", 'userid' => 'x']);
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $warehouse = $this->warehouse();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('warehouses.index'))->assertForbidden();
        $this->post(route('warehouses.store'), self::VALID)->assertForbidden();

        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormMasterGudang', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('dashboard'))->assertSeeInOrder(['Inventory', 'Master', 'Master Gudang']);
        $this->get(route('warehouses.edit', $warehouse))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('warehouses.update', $warehouse), self::VALID)->assertForbidden();
        $this->assertDatabaseCount('mswarehouse', 1);
    }

    public function test_the_same_code_and_name_are_allowed_in_another_branch(): void
    {
        $this->signIn();
        $this->warehouse();

        $this->post(route('warehouses.store'), ['kodecabang' => 'DUA', 'kodegudang' => 'a', 'namagudang' => 'gudang a'])
            ->assertRedirect(route('warehouses.index'));

        $this->assertDatabaseHas('mswarehouse', ['kodecabang' => 'DUA', 'kodegudang' => 'A', 'namagudang' => 'GUDANG A', 'userid' => 'Sari']);
    }

    public function test_only_the_name_can_be_changed_and_it_stays_unique_in_its_branch(): void
    {
        $this->signIn();
        $this->warehouse();
        $second = $this->warehouse(code: 'B');

        $this->put(route('warehouses.update', $second), ['namagudang' => 'gudang a'])->assertSessionHasErrors('namagudang');
        $this->put(route('warehouses.update', $second), ['kodecabang' => 'DUA', 'kodegudang' => 'Z', 'namagudang' => 'gudang b'])
            ->assertRedirect(route('warehouses.index'));

        $this->assertDatabaseHas('mswarehouse', ['rid' => $second->rid, 'kodecabang' => 'MAIN', 'kodegudang' => 'B', 'namagudang' => 'GUDANG B']);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'kode kembar beda huruf' => [['kodegudang' => 'a'], 'kodegudang'],
            'nama kembar beda huruf' => [['namagudang' => 'Gudang A'], 'namagudang'],
            'cabang tidak dikenal' => [['kodecabang' => 'LAIN'], 'kodecabang'],
            'kode kosong' => [['kodegudang' => ''], 'kodegudang'],
            'nama kosong' => [['namagudang' => ''], 'namagudang'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        $this->signIn();
        $this->warehouse();

        $this->post(route('warehouses.store'), [...self::VALID, ...$input])->assertSessionHasErrors($field);

        $this->assertDatabaseCount('mswarehouse', 1);
    }
}
