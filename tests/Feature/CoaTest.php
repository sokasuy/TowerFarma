<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoaTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = [
        'noakun' => '1101', 'namaakun' => 'kas kasir', 'kelompok' => 'ASET',
        'tipe' => 'DETAIL', 'saldo' => 'DEBIT', 'keterangan' => 'Uang di laci',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('msgeneral')->insert(['kategori' => 'kelompok coa', 'keterangan' => 'ASET']);
    }

    private function account(): Coa
    {
        return Coa::create([
            'noakun' => '1101', 'namaakun' => 'KAS', 'kelompok' => 'ASET',
            'tipe' => 'DETAIL', 'debit' => true, 'userid' => 'x',
        ]);
    }

    public function test_a_role_without_rights_is_refused_and_sees_no_menu(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('coa.index'))->assertForbidden();
        $this->post(route('coa.store'), self::VALID)->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee('Akunting');

        $this->assertDatabaseCount('mscoa', 0);
    }

    public function test_a_view_only_role_gets_the_nested_menu_and_a_read_only_form(): void
    {
        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormMasterCOA', 'melihat' => true]);
        $account = $this->account();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('dashboard'))->assertSeeInOrder(['Akunting', 'Master', 'Master COA'])
            ->assertSee(url('master-coa'), false);
        $this->get(route('coa.edit', $account))->assertOk()
            ->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('coa.update', $account), self::VALID)->assertForbidden();
    }

    public function test_an_account_is_stored_with_its_normal_balance(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterCOA', 'melihat' => true, 'menambah' => true]);

        $this->post(route('coa.store'), self::VALID)->assertRedirect(route('coa.index'));

        $this->assertDatabaseHas('mscoa', [
            'noakun' => '1101', 'namaakun' => 'KAS KASIR', 'kelompok' => 'ASET', 'tipe' => 'DETAIL',
            'keterangan' => 'Uang di laci', 'debit' => true, 'kredit' => false, 'userid' => 'Sari',
        ]);
    }

    public function test_the_account_number_cannot_be_changed(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterCOA', 'melihat' => true, 'memperbaharui' => true]);
        $account = $this->account();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('coa.update', $account), [...self::VALID, 'noakun' => '9999', 'saldo' => 'KREDIT'])
            ->assertRedirect(route('coa.index'));

        $this->assertDatabaseHas('mscoa', ['noakun' => '1101', 'debit' => false, 'kredit' => true]);
        $this->assertDatabaseCount('mscoa', 1);

        $this->put(route('coa.update', $account), [...self::VALID, 'tipe' => 'HEADER'])->assertSessionHasErrors('tipe');
    }

    public function test_the_discontinue_date_is_filled_once_and_cleared_on_reactivation(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterCOA', 'melihat' => true, 'memperbaharui' => true]);
        $account = $this->account();
        $this->actingAs(User::factory()->admin()->create());
        $input = [...self::VALID, 'neraca' => '1', 'labarugi' => '1', 'discontinue' => '1'];

        $this->travelTo('2026-12-30 20:00:00'); // sudah 31 Desember di WIB
        $this->put(route('coa.update', $account), $input)->assertRedirect(route('coa.index'));
        $this->travelTo('2027-02-01 03:00:00');
        $this->put(route('coa.update', $account), $input);

        $account->refresh();
        $this->assertTrue($account->neraca && $account->labarugi && $account->discontinue);
        $this->assertSame('2026-12-31', $account->tgldiscontinue?->toDateString());

        $this->put(route('coa.update', $account), [...self::VALID, 'neraca' => '0', 'labarugi' => '0', 'discontinue' => '0']);

        $account->refresh();
        $this->assertFalse($account->neraca || $account->labarugi || $account->discontinue);
        $this->assertNull($account->tgldiscontinue);
    }

    public function test_discontinuing_an_account_used_by_an_item_needs_confirmation(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterCOA', 'melihat' => true, 'memperbaharui' => true]);
        $account = $this->account();
        DB::table('msitem')->insert([
            'kodeitem' => 'BTL', 'namaitem' => 'BOTOL', 'kodetipe' => 'A', 'kodekategori' => 'B', 'kodejenis' => 'C',
            'noakunpersediaan' => '1101', 'userid' => 'x',
        ]);
        $this->actingAs(User::factory()->admin()->create());
        $input = [...self::VALID, 'discontinue' => '1'];

        $this->followingRedirects()->from(route('coa.edit', $account))->put(route('coa.update', $account), $input)
            ->assertSee(['masih dipakai di Master Item', 'Tetap simpan']);
        $this->assertDatabaseHas('mscoa', ['noakun' => '1101', 'discontinue' => false]);
        $this->followingRedirects = false;

        $this->put(route('coa.update', $account), [...$input, 'konfirmasi_discontinue' => '1'])
            ->assertRedirect(route('coa.index'));
        $this->assertDatabaseHas('mscoa', ['noakun' => '1101', 'discontinue' => true]);

        $this->put(route('coa.update', $account), $input)->assertSessionHasNoErrors();
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'dua digit' => [['noakun' => '11'], 'noakun'],
            'lima digit' => [['noakun' => '11000'], 'noakun'],
            'ada huruf' => [['noakun' => '11A0'], 'noakun'],
            'sudah dipakai' => [['noakun' => '1101'], 'noakun'],
            'akhiran 00 bukan header' => [['noakun' => '1200', 'tipe' => 'DETAIL'], 'tipe'],
            'bukan 00 tetapi header' => [['noakun' => '1102', 'tipe' => 'HEADER'], 'tipe'],
            'tipe lain' => [['noakun' => '1102', 'tipe' => 'LAIN'], 'tipe'],
            'kelompok tidak dikenal' => [['noakun' => '1102', 'kelompok' => 'LAIN'], 'kelompok'],
            'saldo kosong' => [['noakun' => '1102', 'saldo' => ''], 'saldo'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        $this->account();
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterCOA', 'melihat' => true, 'menambah' => true]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('coa.store'), [...self::VALID, ...$input])
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('mscoa', 1);
    }
}
