<?php

namespace Tests\Feature;

use App\Actions\Items\SaveItem;
use App\Models\Coa;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['tipe item', 'PJ', 'PRODUK JUAL'], ['kategori item', 'B0001', 'OBAT BATUK'], ['jenis item', 'OBT', 'OBAT BEBAS TERBATAS'],
            ['satuan', null, 'BOX'], ['satuan', null, 'BOTOL'], ['satuan', null, 'STR']] as [$category, $code, $name]) {
            DB::table('msgeneral')->insert(['kategori' => $category, 'kode' => $code, 'keterangan' => $name]);
        }

        foreach ([['1300', 'HEADER'], ['1301', 'DETAIL'], ['1101', 'DETAIL']] as [$number, $type]) {
            DB::table('mscoa')->insert(['noakun' => $number, 'namaakun' => "AKUN {$number}", 'kelompok' => 'ASET', 'tipe' => $type, 'userid' => 'x']);
        }
    }

    public function test_a_discontinued_account_is_offered_only_to_the_item_that_already_uses_it(): void
    {
        DB::table('mscoa')->where('noakun', '1301')->update(['discontinue' => true]);

        $this->assertArrayNotHasKey('1301', Coa::inventoryChoices());
        $this->assertSame('1301 - AKUN 1301', Coa::inventoryChoices('1301')['1301']);
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterItem', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'namaitem' => 'pimtrakol  chery', 'kodetipe' => 'PJ', 'kodekategori' => 'B0001', 'kodejenis' => 'OBT',
            'noakunpersediaan' => '1301', 'stockable' => '1', 'discontinue' => '0',
            'units' => [['satuan' => 'BOTOL'], ['satuan' => 'BOX']], 'utama' => '0',
            'conversions' => [['qtyasal' => '1', 'satuanasal' => 'BOX', 'qtytujuan' => '96', 'satuantujuan' => 'BOTOL']],
            ...$overrides,
        ];
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('items.index'))->assertForbidden();
        $this->post(route('items.store'), $this->input())->assertForbidden();

        Item::create(['kodeitem' => 'CTM', 'namaitem' => 'CTM', 'kodetipe' => 'PJ', 'kodekategori' => 'B0001', 'kodejenis' => 'OBT', 'userid' => 'x']);
        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormMasterItem', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('items.edit', 'CTM'))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('items.update', 'CTM'), $this->input())->assertForbidden();
        $this->assertDatabaseCount('msitem', 1);
    }

    public function test_the_edit_page_shows_the_automatic_reverse_conversion(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input());

        $this->get(route('items.edit', 'PMTRKLCHRY'))->assertOk()->assertSee('1 BOTOL = 0,0104 BOX');
    }

    public function test_an_item_is_stored_with_a_consonant_code_units_and_both_conversion_directions(): void
    {
        $this->signIn();
        $this->get(route('items.create'))->assertOk()->assertSee('AKUN 1301')->assertDontSee('AKUN 1300')->assertDontSee('AKUN 1101');

        $this->post(route('items.store'), $this->input())->assertRedirect(route('items.index'));

        $this->assertDatabaseHas('msitem', [
            'kodeitem' => 'PMTRKLCHRY', 'namaitem' => 'PIMTRAKOL CHERY', 'kodetipe' => 'PJ', 'kodekategori' => 'B0001',
            'noakunpersediaan' => '1301', 'tgldiscontinue' => null, 'userid' => 'Sari',
        ]);
        $this->assertDatabaseHas('msitemunit', ['kodeitem' => 'PMTRKLCHRY', 'satuan' => 'BOTOL', 'utama' => true]);
        $this->assertDatabaseHas('msitemunit', ['satuan' => 'BOX', 'utama' => false]);
        $this->assertDatabaseCount('msconversionunit', 2);
        $this->assertDatabaseHas('msconversionunit', ['qtyasal' => 1, 'satuanasal' => 'BOX', 'qtytujuan' => 96, 'satuantujuan' => 'BOTOL']);
        $this->assertDatabaseHas('msconversionunit', ['qtyasal' => 1, 'satuanasal' => 'BOTOL', 'qtytujuan' => 0.0104, 'satuantujuan' => 'BOX']);
    }

    public function test_digits_are_part_of_the_code_so_strengths_stay_distinct(): void
    {
        $this->signIn();

        $this->post(route('items.store'), $this->input(['namaitem' => 'X 250MG']));
        $this->post(route('items.store'), $this->input(['namaitem' => 'X 500MG']));

        $this->assertSame(['X250MG', 'X500MG'], DB::table('msitem')->orderBy('kodeitem')->pluck('kodeitem')->all());
    }

    public function test_a_duplicate_code_is_reported_with_the_item_that_uses_it(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input());

        $this->getJson(route('items.code.create', ['namaitem' => 'pimtrakol chery']))
            ->assertOk()
            ->assertJson(['generated' => 'PMTRKLCHRY', 'duplicate' => ['name' => 'PIMTRAKOL CHERY', 'url' => route('items.show', 'PMTRKLCHRY')]]);
        $this->getJson(route('items.code.create', ['namaitem' => 'pimtrakol chery', 'kodeitem' => 'pmt2']))
            ->assertJson(['code' => 'PMT2', 'duplicate' => null]);
        $this->get(route('items.show', 'PMTRKLCHRY'))
            ->assertOk()
            ->assertSeeText(['PRODUK JUAL', '1301 - AKUN 1301', 'BOTOL', 'Ya', 'BOX', '1 BOX', '96 BOTOL']);

        $this->post(route('items.store'), $this->input(['namaitem' => 'PIMTRAKOL CHERRY BARU', 'kodeitem' => 'pmt2']));

        $this->assertDatabaseHas('msitem', ['kodeitem' => 'PMT2', 'namaitem' => 'PIMTRAKOL CHERRY BARU']);
    }

    public function test_code_lookup_and_item_info_need_rights(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->getJson(route('items.code.create', ['namaitem' => 'x']))->assertForbidden();
        Item::create(['kodeitem' => 'CTM', 'namaitem' => 'CTM', 'kodetipe' => 'PJ', 'kodekategori' => 'B0001', 'kodejenis' => 'OBT', 'userid' => 'x']);
        $this->get(route('items.show', 'CTM'))->assertForbidden();
    }

    public function test_editing_an_item_warns_when_its_account_is_discontinued(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input());
        $edit = route('items.edit', 'PMTRKLCHRY');

        $this->get($edit)->assertDontSee('sudah discontinue');

        DB::table('mscoa')->where('noakun', '1301')->update(['discontinue' => true, 'tgldiscontinue' => '2026-11-05']);
        $this->get($edit)->assertSeeText('1301 - AKUN 1301')->assertSeeText('sudah discontinue sejak 05-11-2026');

        DB::table('mscoa')->where('noakun', '1301')->update(['tgldiscontinue' => null]);
        $this->get($edit)->assertSeeText('sudah discontinue (tanggalnya tidak tercatat)');
    }

    public function test_expiry_dates_show_and_an_item_with_stock_stays_stockable(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input())->assertSessionHasNoErrors();
        $item = Item::query()->firstOrFail();

        foreach ([['2028-05-31', 'PUR#AKTIF', false], ['2029-01-31', 'PUR#BATAL', true]] as [$date, $invoice, $cancelled]) {
            DB::table('msitemexpirydate')->insert(['kodeitem' => $item->kodeitem, 'tglexpired' => $date, 'nofaktur' => $invoice, 'cancelled' => $cancelled, 'userid' => 'x']);
        }

        $this->get(route('items.edit', $item))->assertSee(['31-05-2028', 'PUR#AKTIF'])->assertDontSee('PUR#BATAL');

        $this->put(route('items.update', $item), $this->input(['stockable' => '0']))->assertSessionHasNoErrors();
        $this->assertFalse($item->fresh()->stockable);
        $this->get(route('items.edit', $item))->assertDontSee('PUR#AKTIF');

        $this->put(route('items.update', $item), $this->input())->assertSessionHasNoErrors();
        DB::table('trtransactionmaterial')->insert(['tanggal' => '2026-12-01', 'kodecabang' => 'Wes', 'kodegudang' => 'G1', 'kodeitem' => $item->kodeitem, 'qtyfactor' => 1, 'qty' => 5, 'trxsource' => 'x', 'trxsourcetable' => 'x', 'trxsourcetablerid' => 1, 'userid' => 'x']);

        $this->put(route('items.update', $item), $this->input(['stockable' => '0']))->assertSessionHasErrors('stockable');
        $this->assertTrue($item->fresh()->stockable);

        // Baris balik membuat stok net 0.
        DB::table('trtransactionmaterial')->insert(['tanggal' => '2026-12-02', 'kodecabang' => 'Wes', 'kodegudang' => 'G1', 'kodeitem' => $item->kodeitem, 'qtyfactor' => -1, 'qty' => 5, 'trxsource' => 'x', 'trxsourcetable' => 'x', 'trxsourcetablerid' => 1, 'userid' => 'x']);
        $this->put(route('items.update', $item), $this->input(['stockable' => '0']))->assertSessionHasNoErrors();
        $this->assertFalse($item->fresh()->stockable);
    }

    public function test_the_menu_is_under_inventory_master(): void
    {
        $this->signIn();

        $this->get(route('dashboard'))->assertSeeInOrder(['Inventory', 'Master', 'Master Item'])->assertSee(url('master-item'), false);
        $this->assertDatabaseHas('msformlist', ['formname' => 'FormMasterItem', 'groupmenucode' => 'mnGroupInventory', 'submenucode' => 'mnSubMaster']);
    }

    public function test_saving_again_keeps_the_rows_and_changes_follow_both_directions(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input());
        $ids = DB::table('msconversionunit')->orderBy('rid')->pluck('rid')->all();

        $this->get(route('items.edit', 'PMTRKLCHRY'))->assertOk()->assertSee('value="96"', false)->assertDontSee('value="0.0104"', false);
        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['namaitem' => 'BATUK ANAK']))->assertRedirect(route('items.index'));

        // Kode tetap walaupun nama diganti, dan baris yang tidak berubah tidak disentuh.
        $this->assertDatabaseHas('msitem', ['kodeitem' => 'PMTRKLCHRY', 'namaitem' => 'BATUK ANAK']);
        $this->assertSame($ids, DB::table('msconversionunit')->orderBy('rid')->pluck('rid')->all());
        $this->assertDatabaseMissing('msconversionunit', [['updated_at', '!=', null]]);

        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input([
            'units' => [['satuan' => 'BOTOL'], ['satuan' => 'BOX']], 'utama' => '1',
            'conversions' => [['qtyasal' => '1', 'satuanasal' => 'BOX', 'qtytujuan' => '48', 'satuantujuan' => 'BOTOL']],
        ]));

        $this->assertSame($ids, DB::table('msconversionunit')->orderBy('rid')->pluck('rid')->all());
        $this->assertDatabaseHas('msconversionunit', ['satuanasal' => 'BOTOL', 'qtytujuan' => 0.0208]);
        $this->assertDatabaseHas('msitemunit', ['satuan' => 'BOX', 'utama' => true]);
        $this->assertDatabaseHas('msitemunit', ['satuan' => 'BOTOL', 'utama' => false]);

        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['units' => [['satuan' => 'BOTOL']], 'conversions' => []]));

        $this->assertDatabaseCount('msitemunit', 1);
        $this->assertDatabaseCount('msconversionunit', 0);
    }

    public function test_the_discontinue_date_is_today_in_wib_and_kept_on_later_saves(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input());

        // 1 Januari 01.00 WIB masih 31 Desember menurut UTC.
        $this->travelTo('2026-12-31 18:00:00');
        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['discontinue' => '1']));
        $this->travelTo('2027-03-01 03:00:00');
        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['discontinue' => '1']));

        $this->assertSame('2027-01-01', Item::findOrFail('PMTRKLCHRY')->tgldiscontinue?->toDateString());

        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['discontinue' => '0']));

        $this->assertNull(Item::findOrFail('PMTRKLCHRY')->tgldiscontinue);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        $conversion = ['qtyasal' => '1', 'satuanasal' => 'BOX', 'qtytujuan' => '96', 'satuantujuan' => 'BOTOL'];
        $new = ['namaitem' => 'OBAT LAIN'];

        return [
            'nama kembar beda huruf' => [['namaitem' => 'Paracetamol'], 'namaitem'],
            'kode bentrok' => [['namaitem' => 'PIRACETAMOL'], 'kodeitem'],
            'kode ketikan sudah dipakai' => [[...$new, 'kodeitem' => 'prctml'], 'kodeitem'],
            'kode berspasi' => [[...$new, 'kodeitem' => 'AB 1'], 'kodeitem'],
            'tanpa konsonan atau angka' => [['namaitem' => 'AIU'], 'kodeitem'],
            'keterangan, bukan kode' => [[...$new, 'kodetipe' => 'PRODUK JUAL'], 'kodetipe'],
            'akun header' => [[...$new, 'noakunpersediaan' => '1300'], 'noakunpersediaan'],
            'akun bukan persediaan' => [[...$new, 'noakunpersediaan' => '1101'], 'noakunpersediaan'],
            'tanpa satuan' => [[...$new, 'units' => []], 'units'],
            'satuan kembar' => [[...$new, 'units' => [['satuan' => 'BOX'], ['satuan' => 'BOX']]], 'units.0.satuan'],
            'dua satuan utama' => [[...$new, 'utama' => ['0', '1']], 'utama'],
            'satuan di luar item' => [[...$new, 'conversions' => [[...$conversion, 'satuantujuan' => 'STR']]], 'conversions.0.satuantujuan'],
            'satuan sama' => [[...$new, 'conversions' => [[...$conversion, 'satuantujuan' => 'BOX']]], 'conversions.0.satuanasal'],
            'pasangan terbalik kembar' => [[...$new, 'conversions' => [$conversion, ['qtyasal' => '96', 'satuanasal' => 'BOTOL', 'qtytujuan' => '1', 'satuantujuan' => 'BOX']]], 'conversions.1.satuanasal'],
            'lima angka desimal' => [[...$new, 'conversions' => [[...$conversion, 'qtytujuan' => '1.00001']]], 'conversions.0.qtytujuan'],
            'kebalikan nol' => [[...$new, 'conversions' => [[...$conversion, 'qtytujuan' => '30000']]], 'conversions.0.qtytujuan'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $overrides, string $field): void
    {
        $this->signIn();
        Item::create(['kodeitem' => 'PRCTML', 'namaitem' => 'PARACETAMOL', 'kodetipe' => 'PJ', 'kodekategori' => 'B0001', 'kodejenis' => 'OBT', 'userid' => 'x']);

        $this->post(route('items.store'), $this->input($overrides))->assertSessionHasErrors($field);

        $this->assertDatabaseCount('msitem', 1);
        $this->assertDatabaseCount('msitemunit', 0);
    }

    public function test_the_main_unit_is_locked_once_the_item_has_a_transaction(): void
    {
        $this->signIn();
        $this->post(route('items.store'), $this->input());
        // Belum ada transaksi: satuan utama masih bisa dipindah.
        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['utama' => '1']))->assertSessionHasNoErrors();
        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input())->assertSessionHasNoErrors();
        DB::table('trpurchasingdetail')->insert(['nofaktur' => 'F1', 'kodeitem' => 'PMTRKLCHRY', 'namaitem' => 'X', 'qty' => 1, 'satuan' => 'BOX', 'stockable' => true, 'harga' => 1, 'total' => 1, 'noakundistribusi' => '1301', 'userid' => 'x']);

        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['utama' => '1']))->assertSessionHasErrors('utama');
        $renamed = $this->input(['units' => [['satuan' => 'STR'], ['satuan' => 'BOX']], 'conversions' => []]);
        $this->put(route('items.update', 'PMTRKLCHRY'), $renamed)->assertSessionHasErrors('utama');
        $this->assertDatabaseHas('msitemunit', ['kodeitem' => 'PMTRKLCHRY', 'satuan' => 'BOTOL', 'utama' => true]);
        $this->get(route('items.edit', 'PMTRKLCHRY'))->assertSee('Satuan utama BOTOL terkunci');

        $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['conversions' => [['qtyasal' => '1', 'satuanasal' => 'BOX', 'qtytujuan' => '100', 'satuantujuan' => 'BOTOL']]]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('msconversionunit', ['satuanasal' => 'BOX', 'qtytujuan' => 100]);

        // BOX dipakai transaksi: tidak bisa diganti atau dihapus.
        foreach ([[['satuan' => 'BOTOL']], [['satuan' => 'BOTOL'], ['satuan' => 'STR']]] as $units) {
            $this->put(route('items.update', 'PMTRKLCHRY'), $this->input(['units' => $units, 'conversions' => []]))->assertSessionHasErrors('units');
        }

        $this->assertDatabaseHas('msitemunit', ['kodeitem' => 'PMTRKLCHRY', 'satuan' => 'BOX']);

        // Transaksi yang masuk sesudah validasi tetap menggagalkan penyimpanan.
        $item = Item::findOrFail('PMTRKLCHRY');
        $this->assertThrows(
            fn () => app(SaveItem::class)->handle($item, ['stockable' => true, 'userid' => 'x'], [['satuan' => 'BOTOL'], ['satuan' => 'BOX']], '1', []),
            ValidationException::class,
        );
        $this->assertDatabaseHas('msitemunit', ['kodeitem' => 'PMTRKLCHRY', 'satuan' => 'BOTOL', 'utama' => true]);
    }
}
