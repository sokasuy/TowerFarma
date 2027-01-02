<?php

namespace Tests\Feature;

use App\Models\General;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeneralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('msgeneralcategorylist')->insert([
            ['kategori' => 'agama', 'locked' => false],
            ['kategori' => 'Kota', 'locked' => null],
            ['kategori' => 'status', 'locked' => true],
        ]);
    }

    public function test_only_superusers_and_admins_can_access_general_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('generals.index'))->assertForbidden();
        $this->post(route('generals.store'), ['kategori' => 'agama', 'keterangan' => 'ISLAM'])->assertForbidden();

        $this->assertDatabaseCount('msgeneral', 0);
    }

    public function test_the_list_and_create_pages_treat_locked_categories_as_read_only(): void
    {
        General::create(['kategori' => 'agama', 'keterangan' => 'ISLAM']);
        General::create(['kategori' => 'status', 'keterangan' => 'LAJANG']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('generals.index'))->assertOk()->assertSee(['Terkunci', 'Ubah', 'Lihat', 'ISLAM', 'LAJANG']);
        $this->get(route('generals.index', ['kategori' => 'agama']))->assertSee('ISLAM')->assertDontSee('LAJANG');
        $this->get(route('generals.create'))->assertOk()
            ->assertSee('value="Kota"', false)
            ->assertDontSee('value="status"', false);
    }

    public function test_only_code_and_description_are_stored_in_capitals(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']))
            ->post(route('generals.store'), ['kategori' => 'Kota', 'kode' => 'sby', 'keterangan' => 'surabaya'])
            ->assertRedirect(route('generals.index'));

        $this->assertDatabaseHas('msgeneral', [
            'kategori' => 'Kota', 'kode' => 'SBY', 'keterangan' => 'SURABAYA', 'userid' => 'Sari',
        ]);
    }

    public function test_an_unlocked_entry_can_be_updated_without_tripping_the_duplicate_rule(): void
    {
        $general = General::create(['kategori' => 'agama', 'keterangan' => 'ISLAM']);

        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']))
            ->put(route('generals.update', $general), ['kategori' => 'agama', 'kode' => 'is', 'keterangan' => 'islam'])
            ->assertRedirect(route('generals.index'));

        $this->assertDatabaseHas('msgeneral', ['rid' => $general->rid, 'kode' => 'IS', 'userid' => 'Sari']);
    }

    public function test_a_locked_entry_is_shown_read_only_and_cannot_be_updated(): void
    {
        $general = General::create(['kategori' => 'status', 'keterangan' => 'LAJANG']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('generals.edit', $general))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('generals.update', $general), ['kategori' => 'agama', 'keterangan' => 'LAIN'])
            ->assertForbidden();

        $this->assertDatabaseHas('msgeneral', ['rid' => $general->rid, 'kategori' => 'status', 'keterangan' => 'LAJANG']);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'kategori terkunci' => [['kategori' => 'status', 'keterangan' => 'CERAI'], 'kategori'],
            'kategori tidak dikenal' => [['kategori' => 'lain', 'keterangan' => 'CERAI'], 'kategori'],
            'keterangan kosong' => [['kategori' => 'agama', 'keterangan' => ''], 'keterangan'],
            'keterangan sudah ada' => [['kategori' => 'agama', 'keterangan' => 'islam'], 'keterangan'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        General::create(['kategori' => 'agama', 'keterangan' => 'ISLAM']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('generals.store'), $input)
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('msgeneral', 1);
    }

    public function test_a_due_term_code_is_a_required_unique_whole_number(): void
    {
        DB::table('msgeneralcategorylist')->insert(['kategori' => 'jatuh tempo', 'locked' => false]);
        $cod = General::create(['kategori' => 'jatuh tempo', 'kode' => '0', 'keterangan' => 'COD']);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
        $term = fn (?string $code) => ['kategori' => 'jatuh tempo', 'kode' => $code, 'keterangan' => 'TEMPO '.$code];

        foreach (['', 'COD', '030', '1.5', '-1', '32768', '0'] as $code) {
            $this->post(route('generals.store'), $term($code))->assertSessionHasErrors('kode');
        }

        $this->assertDatabaseCount('msgeneral', 1);
        $this->post(route('generals.store'), $term('30'))->assertSessionHasNoErrors();
        $this->put(route('generals.update', $cod), ['kategori' => 'jatuh tempo', 'kode' => '0', 'keterangan' => 'TUNAI'])->assertSessionHasNoErrors();
        $this->post(route('generals.store'), ['kategori' => 'agama', 'keterangan' => 'HINDU'])->assertSessionHasNoErrors();

        DB::table('trpurchasing')->insert(['nofaktur' => 'F1', 'tglfaktur' => '2026-12-01', 'nominalfaktur' => 0, 'kodesupplier' => 'DX', 'kodecabang' => 'Wes', 'kodegudang' => 'G1', 'noakun' => '2102', 'jatuhtempo' => 0, 'userid' => 'x']);
        $this->put(route('generals.update', $cod), ['kategori' => 'jatuh tempo', 'kode' => '0', 'keterangan' => 'COD'])->assertForbidden();
        $this->get(route('generals.edit', $cod))->assertSee('sudah dipakai transaksi')->assertDontSee('Simpan');
        $this->get(route('generals.index'))->assertSee('Dipakai transaksi');
        $this->assertDatabaseHas('msgeneral', ['rid' => $cod->rid, 'keterangan' => 'TUNAI']);
    }
}
