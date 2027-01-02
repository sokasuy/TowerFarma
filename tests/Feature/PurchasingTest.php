<?php

namespace Tests\Feature;

use App\Models\Purchasing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Tanggal faktur tidak boleh melebihi hari ini.
        $this->travelTo('2027-03-31');

        foreach ([['1301', 'ASET', 'DETAIL'], ['2100', 'KEWAJIBAN', 'HEADER'], ['2102', 'KEWAJIBAN', 'DETAIL'], ['5101', 'HPP', 'DETAIL'],
            ['5201', 'HPP', 'DETAIL'], ['6101', 'BEBAN OPERASIONAL', 'DETAIL'], ['7101', 'NON-OPERASIONAL', 'DETAIL'], ['7201', 'NON-OPERASIONAL', 'DETAIL'], ['5202', 'HPP', 'DETAIL']] as [$number, $group, $type]) {
            DB::table('mscoa')->insert(['noakun' => $number, 'namaakun' => "AKUN {$number}", 'kelompok' => $group, 'tipe' => $type, 'debit' => $group !== 'KEWAJIBAN' && ! in_array($number, ['5202', '7101']), 'kredit' => $group === 'KEWAJIBAN' || in_array($number, ['5202', '7101']), 'userid' => 'x']);
        }

        DB::table('mssupplier')->insert(['kodesupplier' => 'DX', 'namasupplier' => 'DEXA', 'jatuhtempo' => 30, 'userid' => 'x']);
        DB::table('msgeneral')->insert([['kategori' => 'jatuh tempo', 'kode' => '30', 'keterangan' => '30 HARI', 'userid' => 'x'], ['kategori' => 'jatuh tempo', 'kode' => '7', 'keterangan' => '7 HARI', 'userid' => 'x']]);
        DB::table('msmanufacturer')->insert(['namapabrik' => 'LAMA', 'discontinue' => true, 'userid' => 'x']);
        DB::table('msbranch')->insert([
            ['kodecabang' => 'Wes', 'namacabang' => 'WES', 'startdate' => '2020-01-01', 'userid' => 'x'],
            ['kodecabang' => 'Yen', 'namacabang' => 'YEN', 'startdate' => '2020-01-01', 'userid' => 'x'],
        ]);
        DB::table('mswarehouse')->insert(['kodecabang' => 'Wes', 'kodegudang' => 'G1', 'namagudang' => 'GUDANG 1', 'userid' => 'x']);

        foreach ([['PCT', 'PARACETAMOL', true], ['JASA', 'ONGKOS KIRIM', false]] as [$code, $name, $stockable]) {
            DB::table('msitem')->insert(['kodeitem' => $code, 'namaitem' => $name, 'kodetipe' => 'PJ', 'kodekategori' => 'B', 'kodejenis' => 'O', 'stockable' => $stockable, 'userid' => 'x']);
        }

        foreach ([['PCT', 'STR', true], ['PCT', 'BOX', false], ['PCT', 'DUS', false], ['JASA', 'KALI', true]] as [$code, $unit, $main]) {
            DB::table('msitemunit')->insert(['kodeitem' => $code, 'satuan' => $unit, 'utama' => $main, 'userid' => 'x']);
        }

        foreach ([[1, 'BOX', 48, 'STR'], [1, 'STR', 0.0208, 'BOX']] as [$from, $fromUnit, $to, $toUnit]) {
            DB::table('msconversionunit')->insert(['kodeitem' => 'PCT', 'qtyasal' => $from, 'satuanasal' => $fromUnit, 'qtytujuan' => $to, 'satuantujuan' => $toUnit, 'userid' => 'x']);
        }
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPembelian', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function line(array $overrides = []): array
    {
        return ['kodeitem' => 'PCT', 'qty' => '10', 'satuan' => 'STR', 'harga' => '1000', 'noakundistribusi' => '1301', 'tglexpired' => '2028-05-31', ...$overrides];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'nofaktur' => '', 'tglfaktur' => '2026-12-10', 'kodesupplier' => 'DX', 'kodecabang' => 'Wes', 'kodegudang' => 'G1',
            'noakun' => '2102', 'lines' => [$this->line()], ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function buy(array $overrides = []): Purchasing
    {
        $this->post(route('purchasings.store'), $this->input($overrides))->assertSessionHasNoErrors()->assertRedirect(route('purchasings.index'));

        return Purchasing::query()->orderByDesc('rid')->firstOrFail();
    }

    private function hpp(string $period): ?float
    {
        $value = DB::table('trhpp')->where('kodeitem', 'PCT')->where('periodname', $period)->value('hpp');

        return $value === null ? null : (float) $value;
    }

    /**
     * @return list<array{string, string, float, float}> noakun, journalno, debit, kredit
     */
    private function journal(): array
    {
        return DB::table('trjournaldetail')->orderBy('rid')->get()
            ->map(fn (object $row): array => [$row->noakun, $row->journalno, (float) $row->debit, (float) $row->kredit])->all();
    }

    public function test_another_unit_is_stored_and_posted_in_the_main_unit_with_a_due_date(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $purchasing = $this->buy(['tgljatuhtempo' => '2099-01-01', 'lines' => [
            $this->line(['qty' => '2', 'satuan' => 'BOX']),
            $this->line(['kodeitem' => 'JASA', 'qty' => '1', 'satuan' => 'KALI', 'noakundistribusi' => '5201']),
        ]]);

        $this->assertDatabaseHas('trpurchasingdetail', ['kodeitem' => 'PCT', 'qty' => 2, 'satuan' => 'BOX', 'satuanstok' => 'STR', 'konversi' => 48, 'qtystok' => 96]);
        $this->assertDatabaseHas('trpurchasingdetail', ['kodeitem' => 'JASA', 'satuanstok' => null, 'konversi' => null, 'qtystok' => null]);
        $this->assertDatabaseHas('trtransactionmaterial', ['kodeitem' => 'PCT', 'qtyfactor' => 1, 'qty' => 96, 'satuan' => 'STR']);
        // Default dari supplier, tanggalnya dihitung server.
        $this->assertSame(30, $purchasing->jatuhtempo);
        $this->assertSame('2027-01-09', $purchasing->tgljatuhtempo->toDateString());
        $this->get(route('purchasings.create'))->assertOk()->assertSee('name="jatuhtempo"', false);

        $this->put(route('purchasings.update', $purchasing), $this->input(['jatuhtempo' => '99']))->assertSessionHasErrors('jatuhtempo');
        $this->put(route('purchasings.update', $purchasing), $this->input(['jatuhtempo' => '7']))->assertSessionHasNoErrors();
        $this->assertSame('2026-12-17', $purchasing->fresh()->tgljatuhtempo->toDateString());

        $this->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('trtransactionmaterial', ['kodeitem' => 'PCT', 'qtyfactor' => -1, 'qty' => 10, 'satuan' => 'STR']);
    }

    public function test_a_changed_conversion_only_affects_later_purchases(): void
    {
        $this->signIn();
        $purchasing = $this->buy(['lines' => [$this->line(['qty' => '2', 'satuan' => 'BOX'])]]);
        $rid = $purchasing->details()->value('rid');
        DB::table('msconversionunit')->where('satuanasal', 'BOX')->update(['qtytujuan' => 50]);
        $edit = fn (string $qty, string $price) => $this->put(route('purchasings.update', $purchasing), $this->input(['lines' => [$this->line(['rid' => $rid, 'qty' => $qty, 'satuan' => 'BOX', 'harga' => $price])]]))->assertSessionHasNoErrors();
        $stored = function (int $factor, int $quantity) use ($rid): void {
            $this->assertDatabaseHas('trpurchasingdetail', ['rid' => $rid, 'konversi' => $factor, 'qtystok' => $quantity]);
            $this->assertDatabaseHas('trtransactionmaterial', ['trxsourcetablerid' => $rid, 'qty' => $quantity]);
            $this->assertDatabaseHas('trhppdetail', ['trxsourcetablerid' => $rid, 'qty' => $quantity]);
        };

        $edit('2', '2000');
        $stored(48, 96);
        $edit('3', '2000');
        $stored(48, 144);

        $new = $this->buy(['lines' => [$this->line(['qty' => '2', 'satuan' => 'BOX'])]]);
        $this->assertDatabaseHas('trpurchasingdetail', ['nofaktur' => $new->nofaktur, 'konversi' => 50, 'qtystok' => 100]);

        // Satuan dihapus dari master: baris lama tetap memakai satuan dan konversinya.
        DB::table('msconversionunit')->where('kodeitem', 'PCT')->delete();
        DB::table('msitemunit')->where('kodeitem', 'PCT')->where('satuan', 'BOX')->delete();
        $edit('4', '2000');
        $stored(48, 192);
        $this->get(route('purchasings.edit', $purchasing))->assertSee('<option value="BOX" selected>BOX</option>', false);
    }

    public function test_saving_writes_a_balanced_journal_and_editing_replaces_it(): void
    {
        $this->signIn();
        $purchasing = $this->buy(['lines' => [$this->line(), $this->line(['kodeitem' => 'JASA', 'qty' => '1', 'satuan' => 'KALI', 'harga' => '5000', 'noakundistribusi' => '5201'])]]);

        $this->assertSame([
            ['1301', 'JE2612100001', 10000.0, 0.0],
            ['5201', 'JE2612100001', 5000.0, 0.0],
            ['2102', 'JE2612100001', 0.0, 15000.0],
        ], $this->journal());
        $this->assertDatabaseHas('trjournaldetail', [
            'journaldate' => '2026-12-10', 'tgltransaksi' => '2026-12-10', 'notransaksi' => 'PUR#261210001',
            'deskripsitransaksi' => 'PEMBELIAN|PUR#261210001|DEXA|Wes/G1|PARACETAMOL 10 STR x 1.000,00',
            'trxsource' => 'FormPembelian', 'trxsourcetable' => 'trpurchasingdetail',
        ]);

        $this->buy();
        $this->assertSame('JE2612100002', DB::table('trjournaldetail')->orderByDesc('rid')->value('journalno'));

        $this->put(route('purchasings.update', $purchasing), $this->input(['lines' => [$this->line(['harga' => '2000'])]]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('trjournal', 2);
        $this->assertDatabaseCount('trjournaldetail', 4);
        $this->assertDatabaseHas('trjournaldetail', ['journalno' => 'JE2612100001', 'noakun' => '2102', 'kredit' => 20000]);
    }

    public function test_a_discount_lowers_the_debt_and_keeps_the_journal_balanced(): void
    {
        $this->signIn();
        $purchasing = $this->buy(['potongan' => '500']);

        $this->assertEquals(9500, $purchasing->nominalfaktur);
        $this->assertDatabaseHas('trhutang', ['nofaktur' => $purchasing->nofaktur, 'nominalfaktur' => 9500]);
        $this->assertSame([
            ['1301', 'JE2612100001', 10000.0, 0.0],
            ['5202', 'JE2612100001', 0.0, 500.0],
            ['2102', 'JE2612100001', 0.0, 9500.0],
        ], $this->journal());
        $this->assertSame(1000.0, $this->hpp('DEC-26'));

        $this->post(route('purchasings.store'), $this->input(['potongan' => '10000.01']))->assertSessionHasErrors('potongan');
        $this->post(route('purchasings.store'), $this->input(['lines' => [$this->line(['noakundistribusi' => '5202'])]]))
            ->assertSessionHasErrors('lines.0.noakundistribusi');
        $this->assertDatabaseCount('trpurchasing', 1);
    }

    public function test_a_period_reopens_only_while_later_months_have_no_transactions(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPeriodStatus', 'melihat' => true, 'memperbaharui' => true]);
        $this->travelTo('2027-01-15');
        $this->buy();
        $january = $this->buy(['tglfaktur' => '2027-01-05']);
        $period = DB::table('trperiodstatus')->where('periodname', 'DEC-26')->value('rid');
        $status = fn (): string => DB::table('trperiodstatus')->where('periodname', 'DEC-26')->value('periodstatus');

        $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN'])->assertSessionHasErrors('periodstatus');
        $this->assertSame('CLOSED', $status());

        $this->delete(route('purchasings.destroy', $january), ['tglcancel' => '2027-01-05', 'keterangancancel' => 'salah  input'])
            ->assertSessionHasNoErrors();
        $this->get(route('purchasings.edit', $january))->assertSee('Keterangan: SALAH INPUT');
        $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN'])->assertSessionHasNoErrors();
        $this->assertSame('OPEN', $status());
        $this->buy();

        // Transaksi baru di JAN menutup DEC lagi walaupun baris JAN sudah ada.
        $again = $this->buy(['tglfaktur' => '2027-01-06']);
        $this->assertSame('CLOSED', $status());

        // Cancel di bulan lain meninggalkan baris stok di FEB, jadi DEC tidak bisa dibuka lagi.
        $this->travelTo('2027-02-15');
        $this->buy(['tglfaktur' => '2027-02-01']);
        $this->delete(route('purchasings.destroy', $again), ['tglcancel' => '2027-02-01', 'konfirmasi' => '1'])->assertSessionHasNoErrors();
        $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN'])->assertSessionHasErrors('periodstatus');
    }

    public function test_cancelling_reverses_the_journal_and_clears_stock_hpp_and_debt(): void
    {
        $this->signIn();
        $purchasing = $this->buy();

        $this->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2026-12-10'])->assertForbidden();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $this->actingAs(User::query()->firstOrFail());
        $this->get(route('purchasings.edit', $purchasing))->assertSee('Batalkan faktur');

        // DEC belum CLOSED: cancel tidak boleh ke bulan lain.
        $this->travelTo('2027-01-15');
        $this->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2027-01-05'])->assertSessionHasErrors('tglcancel');
        $this->assertDatabaseCount('trtransactionmaterial', 1);

        $this->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2026-12-10'])->assertRedirect(route('purchasings.index'))->assertSessionHasNoErrors();

        $this->assertTrue($purchasing->fresh()->cancel);
        $this->assertDatabaseCount('trpurchasingdetail', 1);

        foreach (['trhutang', 'trhpp', 'trhppdetail'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        // Stok tidak dihapus: baris masuk dan baris balik.
        $this->assertSame([1, -1], DB::table('trtransactionmaterial')->orderBy('rid')->pluck('qtyfactor')->map(fn ($factor) => (int) $factor)->all());

        $this->assertSame([
            ['1301', 'JE2612100001', 10000.0, 0.0],
            ['2102', 'JE2612100001', 0.0, 10000.0],
            ['1301', 'JE2612100002', 0.0, 10000.0],
            ['2102', 'JE2612100002', 10000.0, 0.0],
        ], $this->journal());
        $this->assertDatabaseHas('trjournaldetail', ['journalno' => 'JE2612100002', 'deskripsitransaksi' => 'CANCELLATION-PEMBELIAN|PUR#261210001|DEXA|Wes/G1']);

        $this->get(route('purchasings.edit', $purchasing))->assertSee('sudah dibatalkan')->assertDontSee('Batalkan faktur')->assertDontSee('Simpan');
        $this->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2026-12-10'])->assertSessionHasErrors('cancel');
        $this->put(route('purchasings.update', $purchasing), $this->input())->assertSessionHasErrors('cancel');
        $this->assertDatabaseCount('trjournaldetail', 4);
        $this->assertDatabaseCount('trhutang', 0);
    }

    public function test_a_paid_invoice_cannot_be_cancelled(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $purchasing = $this->buy();
        DB::table('trhutang')->update(['nominalbayar' => 0.01]);

        $this->followingRedirects()->from(route('purchasings.edit', $purchasing))->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2026-12-10'])
            ->assertSee('sudah dibayar')->assertSee('name="lines[0][rid]"', false)->assertDontSee('Ada isian yang belum benar');

        $this->assertFalse($purchasing->fresh()->cancel);
        $this->assertDatabaseCount('trjournaldetail', 2);
        $this->assertDatabaseCount('trtransactionmaterial', 1);
        $this->assertDatabaseCount('trhutang', 1);
    }

    public function test_future_invoice_dates_and_payment_like_numbers_are_refused(): void
    {
        $this->signIn();
        $this->travelTo('2026-12-10');

        $this->post(route('purchasings.store'), $this->input(['tglfaktur' => '2026-12-11']))->assertSessionHasErrors('tglfaktur');
        $this->post(route('purchasings.store'), $this->input(['nofaktur' => 'pay2612100001']))->assertSessionHasErrors('nofaktur');
        $this->assertDatabaseCount('trpurchasing', 0);
        $this->buy(['nofaktur' => 'PAY-2612100001']);
    }

    public function test_a_new_period_is_open_and_an_old_month_behind_transactions_is_closed(): void
    {
        $this->signIn();
        $status = fn (): array => DB::table('trperiodstatus')->orderBy('perioddatestart')->pluck('periodstatus', 'periodname')->all();

        $this->buy();
        $this->assertDatabaseHas('trperiodstatus', ['trxsource' => 'FormPembelian', 'periodname' => 'DEC-26', 'perioddatestart' => '2026-12-01', 'perioddateend' => '2026-12-31', 'periodstatus' => 'OPEN']);

        $this->buy(['tglfaktur' => '2027-02-01']);
        $this->assertSame(['DEC-26' => 'CLOSED', 'FEB-27' => 'OPEN'], $status());

        $this->post(route('purchasings.store'), $this->input(['tglfaktur' => '2026-11-15']))->assertSessionHasErrors('tglfaktur');
        $this->assertSame(['NOV-26' => 'CLOSED', 'DEC-26' => 'CLOSED', 'FEB-27' => 'OPEN'], $status());
    }

    public function test_a_closed_period_refuses_new_invoices_edits_and_cancel_dates(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $old = $this->buy();
        $this->travelTo('2027-01-15');
        $new = $this->buy(['tglfaktur' => '2027-01-05']);

        $this->post(route('purchasings.store'), $this->input())->assertSessionHasErrors('tglfaktur');
        $this->put(route('purchasings.update', $old), $this->input(['tglfaktur' => '2027-01-05']))->assertSessionHasErrors('tglfaktur');
        $this->put(route('purchasings.update', $new), $this->input())->assertSessionHasErrors('tglfaktur');
        $this->delete(route('purchasings.destroy', $old), ['tglcancel' => '2026-12-10', 'konfirmasi' => '1'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('purchasings.destroy', $new), ['tglcancel' => '2027-01-04'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('purchasings.destroy', $new), ['tglcancel' => '2027-02-01'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('purchasings.destroy', $new))->assertSessionHasErrors('tglcancel');

        $this->assertDatabaseCount('trpurchasing', 2);
        $this->assertDatabaseCount('trjournaldetail', 4);
        $this->assertFalse($old->fresh()->cancel);
        $this->assertSame('2026-12-10', $old->fresh()->tglfaktur->toDateString());
        $this->get(route('purchasings.edit', $old))->assertSee('sudah CLOSED')->assertSee('JAN-27')
            ->assertSee('Batalkan faktur')->assertDontSee('Simpan');
    }

    public function test_the_hpp_of_a_month_opens_with_the_stock_and_hpp_before_it(): void
    {
        $this->signIn();
        $this->buy();
        $this->buy(['tglfaktur' => '2027-01-05', 'lines' => [$this->line(['harga' => '2000'])]]);

        // (10 x 1000 + 10 x 2000) / 20
        $this->assertSame(1500.0, $this->hpp('JAN-27'));

        // FEB tanpa pembelian tetap punya baris, dan stok 20 @1500 menjadi awal MAR.
        $this->buy(['tglfaktur' => '2027-03-05', 'lines' => [$this->line(['qty' => '20', 'harga' => '3000'])]]);
        $this->assertSame(1500.0, $this->hpp('FEB-27'));
        $this->assertSame(2250.0, $this->hpp('MAR-27'));
    }

    public function test_a_closed_month_opens_the_next_one_and_later_months_follow_changes_to_a_reopened_month(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPeriodStatus', 'melihat' => true, 'memperbaharui' => true]);
        $this->travelTo('2027-03-15');
        $december = $this->buy();
        $this->assertNull($this->hpp('JAN-27'));

        // Faktur tanpa barang stok pun menutup DEC, dan semua item yang punya HPP terbawa.
        $service = [$this->line(['kodeitem' => 'JASA', 'satuan' => 'KALI', 'noakundistribusi' => '5201'])];
        $january = $this->buy(['tglfaktur' => '2027-01-05']);
        $march = $this->buy(['tglfaktur' => '2027-03-05', 'lines' => $service]);
        $this->assertSame([1000.0, 1000.0, 1000.0], [$this->hpp('JAN-27'), $this->hpp('FEB-27'), $this->hpp('MAR-27')]);

        $this->delete(route('purchasings.destroy', $march), ['tglcancel' => '2027-03-05'])->assertSessionHasNoErrors();
        $this->delete(route('purchasings.destroy', $january), ['tglcancel' => '2027-01-05', 'konfirmasi' => '1']);
        $this->assertFalse($january->fresh()->cancel);

        $period = fn (string $name): int => DB::table('trperiodstatus')->where('periodname', $name)->value('rid');
        $this->put(route('periods.update', $period('JAN-27')), ['periodstatus' => 'OPEN'])->assertSessionHasNoErrors();
        $this->delete(route('purchasings.destroy', $january), ['tglcancel' => '2027-01-05'])->assertSessionHasNoErrors();
        $this->put(route('periods.update', $period('DEC-26')), ['periodstatus' => 'OPEN'])->assertSessionHasNoErrors();

        $this->put(route('purchasings.update', $december), $this->input(['lines' => [$this->line(['harga' => '4000'])]]))->assertSessionHasNoErrors();
        $this->assertSame([4000.0, 4000.0, 4000.0, 4000.0], [$this->hpp('DEC-26'), $this->hpp('JAN-27'), $this->hpp('FEB-27'), $this->hpp('MAR-27')]);

        // Semua pembelian item dihapus: baris bawaan ikut hilang.
        $this->delete(route('purchasings.destroy', $december), ['tglcancel' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('trhpp', 0);
    }

    public function test_closing_a_period_by_hand_creates_the_next_month_once(): void
    {
        $this->signIn();
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPeriodStatus', 'melihat' => true, 'memperbaharui' => true]);
        $this->buy();
        $period = DB::table('trperiodstatus')->value('rid');

        $this->put(route('periods.update', $period), ['periodstatus' => 'CLOSED'])->assertSessionHasNoErrors();
        $this->put(route('periods.update', $period), ['periodstatus' => 'CLOSED'])->assertSessionHasNoErrors();

        $this->assertSame(1000.0, $this->hpp('JAN-27'));
        $this->assertDatabaseCount('trhpp', 2);
    }

    public function test_cancelling_in_a_later_month_takes_stock_out_then_and_leaves_the_closed_month(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $old = $this->buy();
        $this->travelTo('2027-01-15');
        $this->buy(['tglfaktur' => '2027-01-05', 'lines' => [$this->line(['harga' => '2000'])]]);
        $this->assertSame(1500.0, $this->hpp('JAN-27'));
        $this->get(route('purchasings.edit', $old))->assertSee('Peringatan')->assertSee('name="konfirmasi"', false);

        $this->delete(route('purchasings.destroy', $old), ['tglcancel' => '2027-01-10'])->assertSessionHasErrors('konfirmasi');
        $this->assertFalse($old->fresh()->cancel);
        $this->delete(route('purchasings.destroy', $old), ['tglcancel' => '2027-01-10', 'konfirmasi' => '1'])->assertSessionHasNoErrors();
        // (10 x 1000 + 10 x 2000 - 10 x 1000) / 10
        $this->assertSame(2000.0, $this->hpp('JAN-27'));

        $this->assertSame('2027-01-10', $old->fresh()->tglcancel->toDateString());
        $this->assertSame(1000.0, $this->hpp('DEC-26'));
        $this->assertDatabaseCount('trhppdetail', 3);
        $this->assertDatabaseCount('trtransactionmaterial', 3);
        $this->assertDatabaseHas('trtransactionmaterial', ['tanggal' => '2027-01-10', 'qtyfactor' => -1, 'qty' => 10, 'kodeitem' => 'PCT']);
        $this->assertDatabaseHas('trjournaldetail', ['journaldate' => '2027-01-10', 'journalno' => 'JE2701100001', 'noakun' => '2102', 'debit' => 10000]);
        $this->assertDatabaseMissing('trhutang', ['nofaktur' => $old->nofaktur]);
    }

    public function test_a_cancel_date_cannot_be_after_today(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $old = $this->buy();
        $this->buy(['tglfaktur' => '2027-01-05']);
        $this->travelTo('2027-01-04');

        $this->delete(route('purchasings.destroy', $old), ['tglcancel' => '2027-01-05', 'konfirmasi' => '1'])->assertSessionHasErrors('tglcancel');
        $this->assertFalse($old->fresh()->cancel);

        $this->travelTo('2027-01-05');
        $this->delete(route('purchasings.destroy', $old), ['tglcancel' => '2027-01-05', 'konfirmasi' => '1'])->assertSessionHasNoErrors();

        $this->assertTrue($old->fresh()->cancel);
    }

    public function test_stock_items_need_an_expiry_date_which_is_recorded_and_flagged_on_cancel(): void
    {
        $this->signIn();
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => true]);
        $service = $this->line(['kodeitem' => 'JASA', 'satuan' => 'KALI', 'noakundistribusi' => '5201', 'tglexpired' => '']);

        $this->post(route('purchasings.store'), $this->input(['nofaktur' => 'stok  awal']))->assertSessionHasErrors('nofaktur');
        $this->post(route('purchasings.store'), $this->input(['lines' => [$this->line(['tglexpired' => ''])]]))->assertSessionHasErrors('lines.0.tglexpired');
        $this->assertDatabaseCount('trpurchasing', 0);

        // Item dan tanggal yang sama di dua baris cukup satu baris expiry; barang non-stok tidak dicatat.
        $purchasing = $this->buy(['lines' => [$this->line(), $this->line(), $service]]);
        $this->assertDatabaseCount('msitemexpirydate', 1);
        $this->assertDatabaseHas('msitemexpirydate', ['kodeitem' => 'PCT', 'tglexpired' => '2028-05-31', 'nofaktur' => $purchasing->nofaktur, 'cancelled' => false, 'userid' => 'Sari']);

        $this->put(route('purchasings.update', $purchasing), $this->input(['lines' => [$this->line(['tglexpired' => '2029-01-31'])]]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('msitemexpirydate', 1);
        $this->assertDatabaseHas('msitemexpirydate', ['tglexpired' => '2029-01-31']);

        $this->delete(route('purchasings.destroy', $purchasing), ['tglcancel' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('msitemexpirydate', ['nofaktur' => $purchasing->nofaktur, 'cancelled' => true, 'tglcancel' => '2026-12-10']);
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $this->signIn();
        $purchasing = $this->buy();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('purchasings.index'))->assertForbidden();
        $this->post(route('purchasings.store'), $this->input())->assertForbidden();

        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormPembelian', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('purchasings.index'))->assertOk()->assertSee($purchasing->nofaktur);
        $this->get(route('purchasings.index', ['search' => 'dexa']))->assertOk()->assertSee($purchasing->nofaktur);
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('purchasings.update', $purchasing), $this->input())->assertForbidden();
    }

    public function test_the_form_offers_only_the_allowed_accounts(): void
    {
        $this->signIn();

        $this->get(route('purchasings.create'))->assertOk()
            ->assertSee(['AKUN 2102', 'AKUN 1301', 'AKUN 5201', 'AKUN 6101', 'AKUN 7201'])
            ->assertDontSee('AKUN 2100')->assertDontSee('AKUN 5101')->assertDontSee('AKUN 5202')->assertDontSee('AKUN 7101');
    }

    public function test_a_purchase_fills_the_totals_debt_stock_and_hpp(): void
    {
        $this->signIn();
        $purchasing = $this->buy([
            'nominalfaktur' => '1',
            'lines' => [
                $this->line(['qty' => '1.5', 'satuan' => 'BOX', 'harga' => '48000.50', 'total' => '1']),
                $this->line(['kodeitem' => 'JASA', 'qty' => '1', 'satuan' => 'KALI', 'harga' => '5000', 'noakundistribusi' => '5201']),
            ],
        ]);
        $detail = DB::table('trpurchasingdetail')->where('kodeitem', 'PCT')->first();

        $this->assertSame('PUR#261210001', $purchasing->nofaktur);
        $this->assertEquals(77000.75, $purchasing->nominalfaktur);
        $this->assertEquals(72000.75, $detail->total);
        $this->assertSame(['PARACETAMOL', 'Sari'], [$detail->namaitem, $detail->userid]);
        $this->assertDatabaseHas('trhutang', ['nofaktur' => 'PUR#261210001', 'nominalfaktur' => 77000.75, 'nominalbayar' => 0]);
        $this->assertDatabaseCount('trtransactionmaterial', 1);
        $this->assertDatabaseHas('trtransactionmaterial', [
            'kodecabang' => 'Wes', 'kodegudang' => 'G1', 'kodeitem' => 'PCT', 'qtyfactor' => 1, 'qty' => 72,
            'trxsource' => 'FormPembelian', 'trxsourcetable' => 'trpurchasingdetail', 'trxsourcetablerid' => $detail->rid,
        ]);
        $this->assertDatabaseHas('trhppdetail', ['kodeitem' => 'PCT', 'periodname' => 'DEC-26', 'qty' => 72, 'total' => 72000.75, 'trxsourcetablerid' => $detail->rid]);
        $this->assertDatabaseHas('trhpp', ['kodeitem' => 'PCT', 'periodname' => 'DEC-26', 'periodstart' => '2026-12-01', 'periodend' => '2026-12-31', 'hpp' => 1000.01]);
    }

    public function test_the_number_restarts_each_day_and_ignores_typed_numbers(): void
    {
        $this->signIn();

        $this->assertSame('PUR#261210001', $this->buy()->nofaktur);
        $this->assertSame('PUR#261210ABCDE', $this->buy(['nofaktur' => 'pur#261210abcde'])->nofaktur);
        $this->assertSame('PUR#261210002', $this->buy()->nofaktur);
        $this->assertSame('PUR#261211001', $this->buy(['tglfaktur' => '2026-12-11'])->nofaktur);

        $this->post(route('purchasings.store'), $this->input(['nofaktur' => 'pur#261210001']))->assertSessionHasErrors('nofaktur');
        $this->assertDatabaseCount('trpurchasing', 4);
    }

    public function test_hpp_is_the_monthly_average_and_follows_an_edit_that_moves_and_removes_lines(): void
    {
        $this->signIn();
        $this->buy();
        $second = $this->buy(['lines' => [$this->line(['qty' => '30', 'harga' => '2000']), $this->line(['harga' => '6000'])]]);

        // (10*1000 + 30*2000 + 10*6000) / 50
        $this->assertSame(2600.0, $this->hpp('DEC-26'));

        $kept = DB::table('trpurchasingdetail')->where('nofaktur', $second->nofaktur)->min('rid');
        $this->put(route('purchasings.update', $second), $this->input([
            'tglfaktur' => '2027-01-05',
            'lines' => [$this->line(['rid' => $kept, 'qty' => '5', 'harga' => '3000'])],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1000.0, $this->hpp('DEC-26'));
        // Stok awal 10 @1000 + masuk 5 @3000.
        $this->assertSame(1666.67, $this->hpp('JAN-27'));
        $this->assertDatabaseCount('trpurchasingdetail', 2);
        $this->assertDatabaseCount('trtransactionmaterial', 2);
        $this->assertDatabaseHas('trpurchasingdetail', ['rid' => $kept, 'total' => 15000]);
        $this->assertDatabaseHas('trhutang', ['nofaktur' => $second->nofaktur, 'nominalfaktur' => 15000, 'sisafaktur' => 15000]);
        $this->assertSame($second->nofaktur, $second->fresh()->nofaktur);

        DB::table('trhutang')->where('nofaktur', $second->nofaktur)->update(['nominalbayar' => 500]);
        $this->put(route('purchasings.update', $second), $this->input(['tglfaktur' => '2027-01-05', 'lines' => [$this->line(['rid' => $kept, 'qty' => '1', 'harga' => '100'])]]))
            ->assertSessionHasErrors('cancel');
        $this->get(route('purchasings.edit', $second))->assertSee('sudah dibayar')->assertDontSee('Simpan')->assertDontSee('Batalkan faktur');
        $this->assertDatabaseHas('trhutang', ['nofaktur' => $second->nofaktur, 'nominalfaktur' => 15000]);
        $this->assertSame(1666.67, $this->hpp('JAN-27'));
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<string, mixed>  $line
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_saves_nothing(array $header, array $line, string $error): void
    {
        $this->signIn();

        $this->post(route('purchasings.store'), $this->input([...$header, 'lines' => [$this->line($line)]]))->assertSessionHasErrors($error);

        $this->assertDatabaseCount('trpurchasing', 0);
        $this->assertDatabaseCount('trpurchasingdetail', 0);
        $this->assertDatabaseCount('trtransactionmaterial', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'header account' => [['noakun' => '2100'], [], 'noakun'],
            'non liability account' => [['noakun' => '1301'], [], 'noakun'],
            'warehouse of another branch' => [['kodecabang' => 'Yen'], [], 'kodegudang'],
            'hpp 51 account' => [[], ['noakundistribusi' => '5101'], 'lines.0.noakundistribusi'],
            'negative qty' => [[], ['qty' => '-1'], 'lines.0.qty'],
            'three decimals' => [[], ['qty' => '1.005'], 'lines.0.qty'],
            'negative price' => [[], ['harga' => '-1'], 'lines.0.harga'],
            'discontinued manufacturer' => [[], ['namapabrik' => 'LAMA'], 'lines.0.namapabrik'],
            'unit of another item' => [[], ['satuan' => 'KALI'], 'lines.0.satuan'],
            'unit without conversion' => [[], ['satuan' => 'DUS'], 'lines'],
        ];
    }

    public function test_only_one_user_edits_a_purchase_at_a_time(): void
    {
        $this->signIn();
        $purchasing = $this->buy();
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertSee('data-edit-lock', false);

        $this->actingAs(User::factory()->admin()->create(['name' => 'Budi']));
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertSee('sedang dibuka untuk diubah oleh Sari');
        $this->put(route('purchasings.update', $purchasing), $this->input(['nofaktur' => $purchasing->nofaktur]))->assertSessionHasErrors('cancel');
    }

    public function test_a_stale_page_cannot_be_resubmitted_over_a_newer_save(): void
    {
        $this->signIn();
        $purchasing = $this->buy();
        $edit = route('purchasings.edit', $purchasing);
        $update = fn (string $token, array $line) => $this->from($edit)->put(route('purchasings.update', $purchasing), $this->input(['token_edit' => $token, 'lines' => [$this->line($line)]]));

        $stale = $this->get($edit)->viewData('lockToken');
        $update($stale, ['qty' => '20'])->assertSessionHasNoErrors();

        // Ditolak tanpa mengembalikan isian basi; halaman berikutnya menampilkan data yang tersimpan.
        $update($stale, ['qty' => '30'])->assertRedirect($edit)->assertSessionHasErrors('cancel')->assertSessionMissing('_old_input');
        $this->assertEquals(20, $this->get($edit)->viewData('lineRows')[0]['qty']);

        // Isian basi yang gagal validasi tetap memakai token lama, jadi halamannya hanya bisa dilihat.
        $update($stale, ['qty' => '-1'])->assertSessionHasErrors('lines.0.qty');
        $this->get($edit)->assertOk()->assertSee('sudah diubah sesudah halaman dibuka')->assertDontSee('>Simpan<', false);
    }

    public function test_date_and_supplier_are_locked_once_the_invoice_has_payment_history(): void
    {
        $this->signIn();
        $purchasing = $this->buy();
        DB::table('mssupplier')->insert(['kodesupplier' => 'KF', 'namasupplier' => 'KIMIA', 'jatuhtempo' => 7, 'userid' => 'x']);
        DB::table('trpaymentdetail')->insert(['nopembayaran' => 'PAY2612100001', 'nofaktur' => $purchasing->nofaktur, 'nominalfaktur' => 1, 'tglpelunasanfaktur' => '2026-12-11', 'cancel' => true, 'userid' => 'x']);
        $input = fn (array $change) => $this->input(['nofaktur' => $purchasing->nofaktur, ...$change]);

        $this->put(route('purchasings.update', $purchasing), $input(['tglfaktur' => '2026-12-12']))->assertSessionHasErrors('tglfaktur');
        $this->put(route('purchasings.update', $purchasing), $input(['kodesupplier' => 'KF']))->assertSessionHasErrors('kodesupplier');
        $this->put(route('purchasings.update', $purchasing), $input([]))->assertSessionHasNoErrors();
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertSee('Punya riwayat pembayaran')->assertDontSee('KIMIA');
    }

    public function test_only_a_user_with_an_action_button_locks_the_purchase(): void
    {
        $this->signIn();
        $purchasing = $this->buy();
        DB::table('msroleright')->insert([
            ['role' => 'kasir', 'formname' => 'FormPembelian', 'melihat' => true, 'menghapus' => false],
            ['role' => 'gudang', 'formname' => 'FormPembelian', 'melihat' => true, 'menghapus' => true],
        ]);

        $this->actingAs(User::factory()->create(['role' => 'kasir', 'name' => 'Lihat']));
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertDontSee('data-edit-lock', false);
        $this->post(route('purchasings.lock', $purchasing), ['token' => '0-x'])->assertForbidden();

        // Hanya boleh menghapus: punya tombol Batalkan, jadi ikut mengunci.
        $this->actingAs(User::factory()->create(['role' => 'gudang', 'name' => 'Gudang']));
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertSee('data-edit-lock', false)->assertDontSee('sedang dibuka');

        // Periode CLOSED tanpa hak menghapus: tidak ada tombol aksi.
        DB::table('msroleright')->where('role', 'admin')->update(['menghapus' => false]);
        DB::table('trperiodstatus')->update(['periodstatus' => 'CLOSED']);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Budi']));
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertDontSee('data-edit-lock', false)->assertDontSee('sedang dibuka');
    }
}
