<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = ['kodesupplier' => '', 'namasupplier' => 'kimia farma', 'discontinue' => '0', 'jatuhtempo' => '30'];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('msgeneral')->insert(['kategori' => 'jatuh tempo', 'kode' => '30', 'keterangan' => '30 HARI', 'userid' => 'x']);
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterSupplier', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    private function supplier(): Supplier
    {
        return Supplier::create(['kodesupplier' => 'DX', 'namasupplier' => 'DEXA', 'userid' => 'x']);
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $supplier = $this->supplier();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('suppliers.index'))->assertForbidden();
        $this->post(route('suppliers.store'), self::VALID)->assertForbidden();

        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormMasterSupplier', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('dashboard'))->assertSeeInOrder(['Pembelian', 'Master', 'Master Supplier']);
        $this->get(route('suppliers.edit', $supplier))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('suppliers.update', $supplier), self::VALID)->assertForbidden();
        $this->assertDatabaseCount('mssupplier', 1);
    }

    public function test_an_empty_code_is_generated_from_the_consonants_and_digits_of_the_name(): void
    {
        $this->signIn();

        $this->get(route('suppliers.create'))->assertOk();
        $this->post(route('suppliers.store'), [...self::VALID, 'namasupplier' => ' kimia  farma 2', 'email' => 'Sales@kf.co.id'])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('mssupplier', ['kodesupplier' => 'KMFRM2', 'namasupplier' => 'KIMIA FARMA 2', 'email' => 'Sales@kf.co.id', 'jatuhtempo' => 30, 'userid' => 'Sari']);
    }

    public function test_the_code_can_be_typed_and_a_long_generated_code_is_kept_whole(): void
    {
        $this->signIn();

        $this->post(route('suppliers.store'), [...self::VALID, 'kodesupplier' => 'kf-01'])->assertSessionHasNoErrors();
        $this->post(route('suppliers.store'), [...self::VALID, 'namasupplier' => str_repeat('b', 40)])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mssupplier', ['kodesupplier' => 'KF-01']);
        $this->assertDatabaseHas('mssupplier', ['kodesupplier' => str_repeat('B', 40)]);
    }

    public function test_the_code_stays_and_the_name_stays_unique_on_update(): void
    {
        $this->signIn();
        $this->supplier();
        $this->post(route('suppliers.store'), self::VALID);
        $second = Supplier::findOrFail('KMFRM');

        $this->put(route('suppliers.update', $second), [...self::VALID, 'namasupplier' => 'dexa'])->assertSessionHasErrors('namasupplier');
        $this->put(route('suppliers.update', $second), ['kodesupplier' => 'ZZ', 'namasupplier' => 'kimia farma', 'discontinue' => '1', 'jatuhtempo' => '30'])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('mssupplier', ['kodesupplier' => 'KMFRM', 'namasupplier' => 'KIMIA FARMA', 'discontinue' => true]);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'kode kembar beda huruf' => [['kodesupplier' => 'dx'], 'kodesupplier'],
            'kode otomatis kembar' => [['namasupplier' => 'dox'], 'kodesupplier'],
            'nama kembar beda huruf' => [['namasupplier' => ' dexa '], 'namasupplier'],
            'nama tanpa konsonan' => [['namasupplier' => 'aia'], 'kodesupplier'],
            'kode berspasi' => [['kodesupplier' => 'K F'], 'kodesupplier'],
            'kode terlalu panjang' => [['kodesupplier' => str_repeat('A', 256)], 'kodesupplier'],
            'nama kosong' => [['namasupplier' => ''], 'namasupplier'],
            'email salah' => [['email' => 'bukan-email'], 'email'],
            'tanpa jatuh tempo' => [['jatuhtempo' => ''], 'jatuhtempo'],
            'jatuh tempo di luar daftar' => [['jatuhtempo' => '99'], 'jatuhtempo'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        $this->signIn();
        $this->supplier();

        $this->post(route('suppliers.store'), [...self::VALID, ...$input])->assertSessionHasErrors($field);

        $this->assertDatabaseCount('mssupplier', 1);
    }
}
