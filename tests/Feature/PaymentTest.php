<?php

namespace Tests\Feature;

use App\Actions\Payment\SavePayment;
use App\Models\Attachment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-15');

        foreach ([['1105', 'ASET', true], ['1203', 'ASET', true], ['7203', 'NON-OPERASIONAL', true], ['2102', 'KEWAJIBAN', false]] as [$number, $group, $debit]) {
            DB::table('mscoa')->insert(['noakun' => $number, 'namaakun' => "AKUN {$number}", 'kelompok' => $group, 'tipe' => 'DETAIL', 'debit' => $debit, 'kredit' => ! $debit, 'userid' => 'x']);
        }

        DB::table('mssupplier')->insert(['kodesupplier' => 'DX', 'namasupplier' => 'DEXA', 'userid' => 'x']);
        DB::table('msbank')->insert(['registryidbank' => '123789', 'bankname' => 'BCA', 'norekening' => '123456789', 'bankaccount' => '1105', 'userid' => 'x']);
        $this->invoice('F1', 1000);
        $this->invoice('F2', 500);
    }

    private function invoice(string $number, int $nominal): void
    {
        DB::table('trpurchasing')->insert(['nofaktur' => $number, 'tglfaktur' => '2026-12-05', 'nominalfaktur' => $nominal, 'kodesupplier' => 'DX', 'kodecabang' => 'Wes', 'kodegudang' => 'G1', 'noakun' => '2102', 'userid' => 'x']);
        DB::table('trhutang')->insert(['nofaktur' => $number, 'tglfaktur' => '2026-12-05', 'nominalfaktur' => $nominal, 'nominalbayar' => 0, 'sisafaktur' => $nominal, 'userid' => 'x']);
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPembayaran', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true, 'menghapus' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    /**
     * @param  array<string, int|string>  $amounts  nofaktur => nominal
     * @return array<string, mixed>
     */
    private function input(array $amounts, string $date = '2026-12-10'): array
    {
        $lines = [];

        foreach ($amounts as $number => $amount) {
            $lines[] = ['nofaktur' => $number, 'nominal' => (string) $amount];
        }

        return ['tglpembayaran' => $date, 'registryidbank' => '123789', 'kodesupplier' => 'DX', 'nominalpembayaran' => (string) array_sum(array_map(floatval(...), $amounts)), 'lines' => $lines];
    }

    /**
     * @param  array<string, int|string>  $amounts
     */
    private function pay(array $amounts, string $date = '2026-12-10'): Payment
    {
        $this->post(route('payments.store'), $this->input($amounts, $date))->assertSessionHasNoErrors()->assertRedirect(route('payments.index'));

        return Payment::query()->orderByDesc('rid')->firstOrFail();
    }

    private function assertDebt(string $number, float $paid, float $remaining): void
    {
        $this->assertDatabaseHas('trhutang', ['nofaktur' => $number, 'nominalbayar' => $paid, 'sisafaktur' => $remaining]);
    }

    /**
     * @return list<array{string, float, float}> noakun, debit, kredit
     */
    private function journal(string $number): array
    {
        return DB::table('trjournaldetail')->where('journalno', $number)->orderBy('rid')->get()
            ->map(fn (object $row): array => [$row->noakun, (float) $row->debit, (float) $row->kredit])->all();
    }

    public function test_one_payment_pays_several_invoices_and_journals_debt_against_the_bank(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 400, 'F2' => 500]);

        $this->assertSame('PAY2612100001', $payment->nopembayaran);
        $this->assertEquals(900, $payment->nominalpembayaran);
        $this->assertDebt('F1', 400, 600);
        $this->assertDebt('F2', 500, 0);
        $this->assertSame([['2102', 400.0, 0.0], ['2102', 500.0, 0.0], ['1105', 0.0, 900.0]], $this->journal('JE2612100001'));
        $this->assertDatabaseHas('trjournaldetail', ['notransaksi' => 'PAY2612100001', 'trxsource' => 'FormPembayaran', 'trxsourcetable' => 'trpayment']);
        $this->assertDatabaseHas('trperiodstatus', ['trxsource' => 'FormPembayaran', 'periodname' => 'DEC-26', 'periodstatus' => 'OPEN']);

        $this->assertSame('PAY2612100002', $this->pay(['F1' => 100])->nopembayaran);
        $this->assertSame('PAY2612110001', $this->pay(['F1' => 100], '2026-12-11')->nopembayaran);
        $this->get(route('payments.index'))->assertOk()->assertSee('PAY2612100001');
        $this->get(route('payments.create'))->assertOk()->assertSee('F1')->assertDontSee('value="F2"', false);
    }

    public function test_the_settled_date_follows_whether_the_invoice_is_fully_paid(): void
    {
        $this->signIn();
        $settled = fn (string $number): ?string => DB::table('trpurchasing')->where('nofaktur', $number)->value('tgllunas');

        $first = $this->pay(['F1' => 400]);
        $this->assertNull($settled('F1'));
        $second = $this->pay(['F1' => 600, 'F2' => 500], '2026-12-12');
        $this->assertSame('2026-12-12', $settled('F1'));
        $this->assertSame('2026-12-12', $settled('F2'));

        $this->cancelLine($second, 'F2', '2026-12-12')->assertSessionHasNoErrors();
        $this->assertNull($settled('F2'));

        $this->put(route('payments.update', $first), [...$this->input(['F1' => 300]), 'nominalpembayaran' => '400'])->assertSessionHasNoErrors();
        $this->assertNull($settled('F1'));
        $this->put(route('payments.update', $first), [...$this->input(['F1' => 400]), 'nominalpembayaran' => '400'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-12', $settled('F1'));

        $this->delete(route('payments.destroy', $second), ['tglcancel' => '2026-12-12'])->assertSessionHasNoErrors();
        $this->assertNull($settled('F1'));
    }

    public function test_wrong_amounts_dates_and_repeated_invoices_save_nothing(): void
    {
        $this->signIn();

        foreach (['-1', '0', '1000.01', '1.005'] as $amount) {
            $this->post(route('payments.store'), $this->input(['F1' => $amount]))->assertSessionHasErrors('lines.0.nominal');
        }

        $twice = $this->input(['F1' => 600]);
        $twice['lines'][] = $twice['lines'][0];
        $this->post(route('payments.store'), [...$twice, 'nominalpembayaran' => '1200'])->assertSessionHasErrors('lines.1.nominal');
        $this->post(route('payments.store'), [...$this->input(['F1' => 600]), 'nominalpembayaran' => '599'])->assertSessionHasErrors('nominalpembayaran');
        $this->post(route('payments.store'), $this->input([]))->assertSessionHasErrors('lines');
        $this->post(route('payments.store'), $this->input(['F1' => 100], '2026-12-04'))->assertSessionHasErrors('lines.0.tglpelunasan');
        $this->post(route('payments.store'), $this->input(['F2' => 100, 'F9' => 1]))->assertSessionHasErrors('lines.1.nominal');

        $this->assertDatabaseCount('trpayment', 0);
        $this->assertDatabaseCount('trpaymentdetail', 0);
        $this->assertDatabaseCount('trjournaldetail', 0);
        $this->assertDebt('F2', 0, 500);
    }

    public function test_editing_rewrites_the_debt_and_the_same_journal(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 1000]);

        $this->get(route('payments.edit', $payment))->assertOk()->assertSee('value="F1"', false);
        $change = fn (array $header) => [...$this->input(['F1' => 700, 'F2' => 200]), 'nominalpembayaran' => '1000', ...$header];
        DB::table('msbank')->insert(['registryidbank' => '999', 'bankname' => 'KAS', 'norekening' => '999999', 'bankaccount' => '1105', 'userid' => 'x']);
        $this->put(route('payments.update', $payment), $change(['nominalpembayaran' => '900']))->assertSessionHasErrors('nominalpembayaran');
        // Tanpa aturan decimal, notasi pangkat menghabiskan memori PHP.
        $this->put(route('payments.update', $payment), $change(['nominalpembayaran' => '1e999999999']))->assertSessionHasErrors('nominalpembayaran');
        $this->put(route('payments.update', $payment), $change(['registryidbank' => '999']))->assertSessionHasErrors('registryidbank');
        $this->put(route('payments.update', $payment), $change([]))->assertSessionHasNoErrors();

        $this->assertDebt('F1', 700, 300);
        $this->assertDebt('F2', 200, 300);
        $this->put(route('payments.update', $payment), [...$this->input(['F1' => 700], '2026-12-11'), 'nominalpembayaran' => '1000'])->assertSessionHasErrors('tglpembayaran');
        $this->assertDatabaseHas('trpaymentdetail', ['nofaktur' => 'F2', 'tglpelunasanfaktur' => '2026-12-10']);
        $this->assertSame('PAY2612100001', $payment->fresh()->nopembayaran);
        $this->assertDatabaseCount('trpaymentdetail', 2);
        $this->assertDatabaseCount('trjournal', 1);
        $this->assertSame([['2102', 700.0, 0.0], ['2102', 200.0, 0.0], ['1203', 100.0, 0.0], ['1105', 0.0, 1000.0]], $this->journal('JE2612100001'));
    }

    public function test_cancelling_returns_only_this_payment_and_reverses_its_journal(): void
    {
        $this->signIn();
        $first = $this->pay(['F1' => 300]);
        $second = $this->pay(['F1' => 200]);

        $this->delete(route('payments.destroy', $second), ['tglcancel' => '2027-01-02'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('payments.destroy', $second), ['tglcancel' => '2026-12-12', 'keterangancancel' => 'salah'])->assertSessionHasNoErrors();

        $this->assertDebt('F1', 300, 700);
        $this->assertTrue($second->fresh()->cancel);
        $this->assertFalse($first->fresh()->cancel);
        $this->assertSame([['2102', 0.0, 200.0], ['1105', 200.0, 0.0]], $this->journal('JE2612120001'));
        $this->get(route('payments.edit', $second))->assertOk()->assertSee('sudah dibatalkan')->assertDontSee('Simpan');
        $this->put(route('payments.update', $second), $this->input(['F1' => 200]))->assertSessionHasErrors('cancel');
        $this->delete(route('payments.destroy', $second), ['tglcancel' => '2026-12-12'])->assertSessionHasErrors('cancel');
        $this->assertDebt('F1', 300, 700);

        // Cancel pembelian menghapus hutangnya; baris pembayaran yang dibatalkan tetap tampil.
        DB::table('trpurchasing')->where('nofaktur', 'F1')->update(['cancel' => true]);
        DB::table('trhutang')->where('nofaktur', 'F1')->delete();
        $this->get(route('payments.edit', $second))->assertOk()->assertSee('<td>F1</td>', false);
    }

    public function test_invoice_numbers_that_look_like_the_same_number_are_different_invoices(): void
    {
        $this->signIn();
        $this->invoice('0012', 100);
        $this->invoice('12', 200);

        $lines = [['nofaktur' => '0012', 'nominal' => '100'], ['nofaktur' => '12', 'nominal' => '200']];
        $this->post(route('payments.store'), [...$this->input([]), 'nominalpembayaran' => '300', 'lines' => $lines])->assertSessionHasNoErrors();

        $this->assertDebt('0012', 100, 0);
        $this->assertDebt('12', 200, 0);
    }

    public function test_a_closed_payment_period_refuses_edits_and_is_cancelled_in_a_later_month_with_confirmation(): void
    {
        $this->signIn();
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPeriodStatus', 'melihat' => true, 'memperbaharui' => true]);
        $old = $this->pay(['F1' => 300]);
        $this->pay(['F1' => 100], '2027-01-05');

        $this->post(route('payments.store'), $this->input(['F1' => 100]))->assertSessionHasErrors('tglpembayaran');
        $this->put(route('payments.update', $old), $this->input(['F1' => 100], '2027-01-05'))->assertSessionHasErrors('tglpembayaran');
        $period = DB::table('trperiodstatus')->where('periodname', 'DEC-26')->value('rid');
        $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN'])->assertSessionHasErrors('periodstatus');
        $this->delete(route('payments.destroy', $old), ['tglcancel' => '2027-01-10'])->assertSessionHasErrors('konfirmasi');
        $this->delete(route('payments.destroy', $old), ['tglcancel' => '2027-01-10', 'konfirmasi' => '1'])->assertSessionHasNoErrors();

        $this->assertDebt('F1', 100, 900);
        $this->assertDatabaseHas('trjournaldetail', ['journaldate' => '2027-01-10', 'noakun' => '1105', 'debit' => 300]);
        // Cancel di bulan lain: periode DEC tetap tidak bisa dibuka, walaupun pembayaran JAN dibatalkan.
        $this->delete(route('payments.destroy', Payment::query()->orderByDesc('rid')->firstOrFail()), ['tglcancel' => '2027-01-05'])->assertSessionHasNoErrors();
        $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN'])->assertSessionHasErrors('periodstatus');
    }

    public function test_purchase_periods_do_not_close_payment_periods_and_future_dates_are_refused(): void
    {
        $this->signIn();
        DB::table('trperiodstatus')->insert(['trxsource' => 'FormPembelian', 'periodname' => 'DEC-26', 'perioddatestart' => '2026-12-01', 'perioddateend' => '2026-12-31', 'periodstatus' => 'CLOSED', 'userid' => 'x']);
        DB::table('trpurchasing')->where('nofaktur', 'F2')->update(['tglfaktur' => '2027-01-03']);

        $this->pay(['F1' => 100]);
        $this->post(route('payments.store'), $this->input(['F1' => 100], '2027-01-16'))->assertSessionHasErrors('tglpembayaran');
        $this->assertDatabaseHas('trperiodstatus', ['trxsource' => 'FormPembayaran', 'periodname' => 'DEC-26', 'periodstatus' => 'OPEN']);
    }

    public function test_a_purchase_cannot_be_cancelled_before_its_payment_was(): void
    {
        $this->signIn();
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPembelian', 'melihat' => true, 'menghapus' => true]);
        $payment = $this->pay(['F1' => 100]);
        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2026-12-20'])->assertSessionHasNoErrors();
        $invoice = DB::table('trpurchasing')->where('nofaktur', 'F1')->value('rid');

        $this->delete(route('purchasings.destroy', $invoice), ['tglcancel' => '2026-12-19'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('purchasings.destroy', $invoice), ['tglcancel' => '2026-12-20'])->assertSessionHasNoErrors();
    }

    /**
     * @return list<array{string, string, float, float}> journaldate, noakun, debit, kredit
     */
    private function ledger(): array
    {
        return DB::table('trjournaldetail')->orderBy('rid')->get()
            ->map(fn (object $row): array => [substr($row->journaldate, 0, 10), $row->noakun, (float) $row->debit, (float) $row->kredit])->all();
    }

    private function balance(string $account): float
    {
        return (float) DB::table('trjournaldetail')->where('noakun', $account)->sum(DB::raw('debit - kredit'));
    }

    /**
     * @return array<string, string>
     */
    private function slice(string $number, int|string $amount, string $date): array
    {
        return ['nofaktur' => $number, 'nominal' => (string) $amount, 'tglpelunasan' => $date];
    }

    public function test_an_overpayment_is_held_in_1203_and_settles_a_later_invoice_after_the_month_closed(): void
    {
        $this->signIn();
        $this->post(route('payments.store'), [...$this->input(['F1' => 1000]), 'nominalpembayaran' => '1300'])->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->assertSame([
            ['2026-12-10', '2102', 1000.0, 0.0],
            ['2026-12-10', '1203', 300.0, 0.0],
            ['2026-12-10', '1105', 0.0, 1300.0],
        ], $this->ledger());
        $this->get(route('payments.index', ['sisa' => 1]))->assertSee($payment->nopembayaran);

        // Pembayaran lain di Januari menutup Desember.
        $this->pay(['F2' => 100], '2027-01-05');
        $this->invoice('F3', 800);
        DB::table('trpurchasing')->where('nofaktur', 'F3')->update(['tglfaktur' => '2027-01-08']);
        $this->get(route('payments.edit', $payment))->assertOk()->assertSee(route('payments.allocate', $payment))->assertSee('value="F3"', false)->assertDontSee('>Simpan<', false);

        $allocate = fn (array $line) => $this->post(route('payments.allocate', $payment), ['lines' => [$line]]);
        $allocate($this->slice('F3', 301, '2027-01-10'))->assertSessionHasErrors('lines');
        $allocate($this->slice('F3', 100, '2027-01-07'))->assertSessionHasErrors('lines.0.tglpelunasan');
        $allocate($this->slice('F3', 100, '2027-01-16'))->assertSessionHasErrors('lines.0.tglpelunasan');
        $allocate($this->slice('F3', 100, '2026-12-20'))->assertSessionHasErrors('lines.0.tglpelunasan');
        $allocate($this->slice('F1', 1, '2027-01-10'))->assertSessionHasErrors('lines.0.nominal');
        $allocate($this->slice('F3', 200, '2027-01-10'))->assertSessionHasNoErrors();

        $this->assertSame([['2027-01-10', '2102', 200.0, 0.0], ['2027-01-10', '1203', 0.0, 200.0]], array_slice($this->ledger(), -2));
        $this->assertDebt('F3', 200, 600);
        $this->assertSame(100.0, (float) (string) $payment->fresh()->leftover());

        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2026-12-09'])->assertSessionHasErrors('tglkerugian');
        // Periode Desember sudah CLOSED.
        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2026-12-20'])->assertSessionHasErrors('tglkerugian');
        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2027-01-16'])->assertSessionHasErrors('tglkerugian');
        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2027-01-12'])->assertSessionHasNoErrors();

        $this->assertSame([['2027-01-12', '7203', 100.0, 0.0], ['2027-01-12', '1203', 0.0, 100.0]], array_slice($this->ledger(), -2));
        $this->assertSame(0.0, $this->balance('1203'));
        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2027-01-12'])->assertSessionHasErrors('tglkerugian');
        $this->get(route('payments.edit', $payment))->assertSee('dicatat sebagai kerugian');

        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2027-01-11', 'konfirmasi' => '1'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2027-01-15', 'konfirmasi' => '1'])->assertSessionHasNoErrors();

        $this->assertDebt('F1', 0, 1000);
        $this->assertDebt('F3', 0, 800);

        foreach (['1203', '7203'] as $account) {
            $this->assertSame(0.0, $this->balance($account));
        }

        // Hanya pembayaran Januari yang lain yang masih membebani bank.
        $this->assertSame(-100.0, $this->balance('1105'));
    }

    public function test_a_later_settlement_date_goes_through_1203_and_edits_rewrite_it(): void
    {
        $this->signIn();
        $input = $this->input(['F1' => 400, 'F2' => 500]);
        $input['lines'][1]['tglpelunasan'] = '2026-12-20';
        $this->post(route('payments.store'), $input)->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->assertSame([
            ['2026-12-10', '2102', 400.0, 0.0],
            ['2026-12-10', '1203', 500.0, 0.0],
            ['2026-12-10', '1105', 0.0, 900.0],
            ['2026-12-20', '2102', 500.0, 0.0],
            ['2026-12-20', '1203', 0.0, 500.0],
        ], $this->ledger());

        $input['lines'][1]['tglpelunasan'] = '2026-12-21';
        $this->put(route('payments.update', $payment), $input)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('trjournal', 2);
        $this->assertDatabaseCount('trjournaldetail', 5);
        $this->assertDatabaseHas('trjournal', ['journalno' => 'JE2612100001']);
        $this->assertDatabaseHas('trjournal', ['journalno' => 'JE2612210001']);
        $this->assertDebt('F2', 500, 0);
    }

    public function test_cancelling_in_another_month_is_refused_while_the_payment_period_is_open(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 100]);

        try {
            app(SavePayment::class)->cancel($payment, '2027-01-02', null, 'x');
            $this->fail('Cancel di bulan lain harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tglcancel', $exception->errors());
        }

        $this->assertFalse($payment->fresh()->cancel);
        $this->assertDebt('F1', 100, 900);
        $this->assertDatabaseHas('trperiodstatus', ['trxsource' => 'FormPembayaran', 'periodname' => 'DEC-26', 'periodstatus' => 'OPEN']);
    }

    public function test_the_cancel_date_starts_at_the_last_settlement(): void
    {
        $this->signIn();
        $input = $this->input(['F1' => 400]);
        $input['lines'][0]['tglpelunasan'] = '2026-12-20';
        $this->post(route('payments.store'), $input)->assertSessionHasNoErrors();

        $this->get(route('payments.edit', Payment::query()->firstOrFail()))->assertOk()->assertSee('min="2026-12-20"', false);
    }

    public function test_a_payment_is_for_one_supplier_only(): void
    {
        $this->signIn();
        DB::table('trpurchasing')->where('nofaktur', 'F2')->update(['kodesupplier' => 'KF']);

        $this->post(route('payments.store'), $this->input(['F1' => 100, 'F2' => 100]))->assertSessionHasErrors('lines.1.nominal');
        $this->assertDatabaseCount('trpayment', 0);
        $this->pay(['F1' => 100]);
        $this->assertDatabaseHas('trpayment', ['kodesupplier' => 'DX']);
    }

    public function test_lines_settled_on_the_same_day_share_one_1203_row(): void
    {
        $this->signIn();
        $input = $this->input(['F1' => 400, 'F2' => 500]);
        $input['lines'][0]['tglpelunasan'] = $input['lines'][1]['tglpelunasan'] = '2026-12-20';
        $this->post(route('payments.store'), $input)->assertSessionHasNoErrors();

        $this->assertSame([['2102', 400.0, 0.0], ['2102', 500.0, 0.0], ['1203', 0.0, 900.0]], $this->journal('JE2612200001'));
    }

    public function test_a_closed_payment_can_take_the_rest_of_an_invoice_it_already_pays(): void
    {
        $this->signIn();
        $this->post(route('payments.store'), [...$this->input(['F1' => 400]), 'nominalpembayaran' => '1300'])->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();
        $this->pay(['F2' => 100], '2027-01-05');

        $this->post(route('payments.allocate', $payment), ['lines' => [$this->slice('F1', 600, '2027-01-10')]])->assertSessionHasNoErrors();

        $this->assertDebt('F1', 1000, 0);
        $this->assertSame(300.0, (float) (string) $payment->fresh()->leftover());
        $this->get(route('payments.edit', $payment))->assertOk()->assertSee('10-01-2027');
    }

    public function test_an_untouched_line_survives_another_payments_cancel_and_a_new_line_waits_for_it(): void
    {
        $this->signIn();
        $a = $this->pay(['F1' => 100], '2026-12-05');
        DB::table('trpayment')->update(['nominalpembayaran' => 500]);
        $b = $this->pay(['F1' => 900], '2026-12-06');
        $this->delete(route('payments.destroy', $b), ['tglcancel' => '2026-12-20'])->assertSessionHasNoErrors();

        $input = fn (array $lines) => [...$this->input([], '2026-12-05'), 'nominalpembayaran' => '500', 'lines' => $lines];
        $old = $this->slice('F1', 100, '2026-12-05');

        $this->put(route('payments.update', $a), $input([$this->slice('F1', 101, '2026-12-05')]))->assertSessionHasErrors('lines.0.tglpelunasan');
        $this->put(route('payments.update', $a), $input([$old, $this->slice('F1', 400, '2026-12-19')]))->assertSessionHasErrors('lines.1.tglpelunasan');
        $this->get(route('payments.edit', $a))->assertOk()->assertSee('name="lines[N', false);
        $this->put(route('payments.update', $a), $input([$old, $this->slice('F1', 400, '2026-12-20')]))->assertSessionHasNoErrors();
        $this->assertDebt('F1', 500, 500);
    }

    public function test_an_invoice_is_not_paid_again_before_the_date_its_old_payment_was_cancelled(): void
    {
        $this->signIn();
        $first = $this->pay(['F1' => 100], '2026-12-05');
        $this->delete(route('payments.destroy', $first), ['tglcancel' => '2026-12-20'])->assertSessionHasNoErrors();

        $this->post(route('payments.store'), $this->input(['F1' => 100], '2026-12-10'))->assertSessionHasErrors('lines.0.tglpelunasan');
        $this->pay(['F1' => 100], '2026-12-20');
    }

    public function test_a_payment_cancelled_in_a_later_month_also_locks_the_months_between(): void
    {
        $this->signIn();
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormPeriodStatus', 'melihat' => true, 'memperbaharui' => true]);
        $old = $this->pay(['F1' => 100], '2026-12-05');
        DB::table('trperiodstatus')->insert(['trxsource' => 'FormPembayaran', 'periodname' => 'JAN-27', 'perioddatestart' => '2027-01-01', 'perioddateend' => '2027-01-31', 'periodstatus' => 'OPEN', 'userid' => 'x']);
        DB::table('trperiodstatus')->where('periodname', 'DEC-26')->update(['periodstatus' => 'CLOSED']);
        $this->delete(route('payments.destroy', $old), ['tglcancel' => '2027-01-10', 'konfirmasi' => '1'])->assertSessionHasNoErrors();
        DB::table('trperiodstatus')->insert(['trxsource' => 'FormPembayaran', 'periodname' => 'NOV-26', 'perioddatestart' => '2026-11-01', 'perioddateend' => '2026-11-30', 'periodstatus' => 'CLOSED', 'userid' => 'x']);

        foreach (['NOV-26', 'DEC-26'] as $name) {
            $period = DB::table('trperiodstatus')->where('periodname', $name)->value('rid');
            $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN'])->assertSessionHasErrors('periodstatus');
        }
    }

    public function test_rights_are_required(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 300]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('payments.index'))->assertForbidden();
        $this->post(route('payments.store'), $this->input(['F1' => 1]))->assertForbidden();

        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormPembayaran', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('payments.edit', $payment))->assertOk()->assertDontSee('Simpan')->assertDontSee('Batalkan pembayaran');
        $this->put(route('payments.update', $payment), $this->input(['F1' => 1]))->assertForbidden();
        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2026-12-10'])->assertForbidden();
        $this->post(route('payments.allocate', $payment), ['lines' => []])->assertForbidden();
        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2026-12-10'])->assertForbidden();
    }

    private function cancelLine(Payment $payment, string $invoice, string $date): TestResponse
    {
        $detail = DB::table('trpaymentdetail')->where('nopembayaran', $payment->nopembayaran)->where('nofaktur', $invoice)->where('cancel', false)->value('rid');

        return $this->delete(route('payments.lines.destroy', [$payment, $detail]), ['tglbatal' => $date]);
    }

    /** @return array<string, float> noakun => debit - kredit, yang tidak 0 saja */
    private function balances(): array
    {
        return DB::table('trjournaldetail')->get()->groupBy('noakun')
            ->map(fn ($rows): float => round($rows->sum(fn (object $row): float => $row->debit - $row->kredit), 2))
            ->filter()->all();
    }

    public function test_cancelling_one_line_returns_its_debt_and_money_and_keeps_the_journal_history(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 400, 'F2' => 500]);
        $original = $this->journal('JE2612100001');

        $this->cancelLine($payment, 'F1', '2026-12-09')->assertSessionHasErrors('tglbatal');
        $this->cancelLine($payment, 'F1', '2027-01-02')->assertSessionHasErrors('tglbatal');
        $this->cancelLine($payment, 'F1', '2026-12-20')->assertSessionHasNoErrors();

        $this->assertDebt('F1', 0, 1000);
        $this->assertDebt('F2', 500, 0);
        $this->assertSame($original, $this->journal('JE2612100001'));
        $this->assertSame([['2102', 0.0, 400.0], ['1203', 400.0, 0.0]], $this->journal('JE2612200001'));
        $this->assertDatabaseHas('trpaymentdetail', ['nofaktur' => 'F1', 'cancel' => true]);
        $this->assertSame('400.00', (string) $payment->fresh()->leftover()->toScale(2));
        // Baris F1 hilang dari pembayaran ini; F1 hanya muncul lagi sebagai faktur berhutang yang bisa dipotong.
        $view = $this->get(route('payments.edit', $payment))->assertOk()->assertSee('Batalkan potongan');
        $this->assertSame(['F2'], $view->viewData('rows')->pluck('invoice.nofaktur')->all());

        // Isian dikunci supaya riwayat tidak tertimpa.
        $this->put(route('payments.update', $payment), [...$this->input(['F2' => 500]), 'nominalpembayaran' => '900'])->assertSessionHasErrors('cancel');

        // Uang dan fakturnya baru tersedia lagi pada tanggal batal.
        $again = ['lines' => [['nofaktur' => 'F1', 'nominal' => '400', 'tglpelunasan' => '2026-12-15']]];
        $this->post(route('payments.allocate', $payment), $again)->assertSessionHasErrors('lines.0.tglpelunasan');
        $again['lines'][0]['tglpelunasan'] = '2026-12-20';
        $this->post(route('payments.allocate', $payment), $again)->assertSessionHasNoErrors();
        $this->assertDebt('F1', 400, 600);

        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2026-12-19'])->assertSessionHasErrors('tglcancel');
        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2026-12-21'])->assertSessionHasNoErrors();
        $this->assertSame([], $this->balances());
        $this->assertDebt('F1', 0, 1000);
        $this->assertDebt('F2', 0, 500);
    }

    public function test_a_line_of_a_closed_period_is_cancelled_in_a_later_month_with_confirmation(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 400]);
        $this->pay(['F2' => 100], '2027-01-05');

        $this->cancelLine($payment, 'F1', '2027-01-06')->assertSessionHasErrors('konfirmasi_batal');
        $detail = DB::table('trpaymentdetail')->where('nofaktur', 'F1')->value('rid');
        $this->delete(route('payments.lines.destroy', [$payment, $detail]), ['tglbatal' => '2027-01-06', 'konfirmasi_batal' => '1'])->assertSessionHasNoErrors();
        $this->assertDebt('F1', 0, 1000);
        // Sudah dibatalkan: tidak bisa dua kali.
        $this->delete(route('payments.lines.destroy', [$payment, $detail]), ['tglbatal' => '2027-01-06'])->assertNotFound();

        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2027-01-05'])->assertSessionHasErrors('tglkerugian');
        $this->post(route('payments.writeoff', $payment), ['tglkerugian' => '2027-01-06'])->assertSessionHasNoErrors();
        $this->assertEquals(400, $payment->fresh()->nominalkerugian);
    }

    public function test_cancelling_a_line_needs_the_delete_right(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 400]);
        DB::table('msroleright')->update(['menghapus' => false]);
        $this->actingAs(auth()->user()->fresh());

        $this->cancelLine($payment, 'F1', '2026-12-20')->assertForbidden();
        $this->assertDebt('F1', 400, 600);
    }

    public function test_only_one_user_edits_a_payment_at_a_time(): void
    {
        $this->signIn();
        $payment = $this->pay(['F1' => 400]);
        $first = auth()->user();
        $change = [...$this->input(['F1' => 300]), 'nominalpembayaran' => '400'];

        $token = $this->get(route('payments.edit', $payment))->assertOk()->assertSee('data-edit-lock', false)->viewData('lockToken');

        $this->actingAs(User::factory()->admin()->create(['name' => 'Budi']));
        $other = $this->get(route('payments.edit', $payment))->assertOk()->assertSee('sedang dibuka untuk diubah oleh Sari')
            ->assertDontSee('Batalkan pembayaran')->viewData('lockToken');
        $this->put(route('payments.update', $payment), [...$change, 'token_edit' => $other])->assertSessionHasErrors('cancel');
        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2026-12-11'])->assertSessionHasErrors('cancel');
        $this->cancelLine($payment, 'F1', '2026-12-11')->assertSessionHasErrors('cancel');
        $this->assertDebt('F1', 400, 600);
        // Melepas dengan token orang lain tidak membuka kunci.
        $this->post(route('payments.lock', $payment), ['token' => $other, 'lepas' => '1'])->assertNoContent();
        $this->post(route('payments.lock', $payment), ['token' => $other])->assertOk()->assertJsonPath('pesan', fn (?string $text): bool => str_contains((string) $text, 'Sari'));

        $this->actingAs($first);
        $this->post(route('payments.lock', $payment), ['token' => $token, 'lepas' => '1'])->assertNoContent();

        $this->actingAs(User::factory()->admin()->create(['name' => 'Rina']));
        $second = $this->get(route('payments.edit', $payment))->assertDontSee('sedang dibuka')->viewData('lockToken');
        $this->put(route('payments.update', $payment), [...$change, 'token_edit' => $second])->assertSessionHasNoErrors();

        // Halaman yang dibuka sebelum penyimpanan itu sudah basi; kuncinya sendiri sudah lepas.
        $this->actingAs($first);
        $this->put(route('payments.update', $payment), [...$change, 'token_edit' => $token])->assertSessionHasErrors('cancel');
        $this->get(route('payments.edit', $payment))->assertDontSee('sedang dibuka');
    }

    public function test_a_payment_keeps_attachments_even_after_it_is_cancelled(): void
    {
        Storage::fake('attachment');
        $this->signIn();
        $payment = $this->pay(['F1' => 400]);
        $upload = ['file' => UploadedFile::fake()->create('bukti.pdf', 5), 'name' => 'Bukti'];

        $this->postJson(route('payments.attachments.upload', $payment), $upload)->assertCreated();
        $attachment = Attachment::ownedBy($payment)->sole();
        $this->assertSame(['PEMBAYARAN', $payment->nopembayaran, 'FormPembayaran'], [$attachment->jenisdokumen, $attachment->nodokumen, $attachment->groupdata]);

        $this->delete(route('payments.destroy', $payment), ['tglcancel' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->get(route('payments.index'))->assertSee(route('payments.attachments.index', $payment));
        $this->get(route('payments.edit', $payment))->assertSee(route('payments.attachments.index', $payment));
        $this->get(route('payments.attachments.index', $payment))->assertOk()->assertSee('Bukti.pdf');
        $this->get(route('payments.attachments.show', [$payment, $attachment->rid]))->assertOk();
        $this->putJson(route('payments.attachments.update', [$payment, $attachment->rid]), ['name' => 'Final'])->assertOk();
        $this->deleteJson(route('payments.attachments.destroy', [$payment, $attachment->rid]))->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->get(route('payments.attachments.index', $payment))->assertForbidden();
    }
}
