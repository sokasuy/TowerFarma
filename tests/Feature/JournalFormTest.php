<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JournalFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['1301' => 'PERSEDIAAN OBAT', '2102' => 'HUTANG DAGANG'] as $code => $name) {
            DB::table('mscoa')->insert(['noakun' => $code, 'namaakun' => $name, 'kelompok' => 'ASET', 'tipe' => 'DETAIL', 'userid' => 'x']);
        }

        $this->journal('JE2612010001', '2026-12-01', 'INV/001', 'FormPembelian', 'PEMBELIAN');
        $this->journal('JE2612020001', '2026-12-02', 'INV/001', 'FormPembelian', 'CANCELLATION-PEMBELIAN', reversed: true);
        $this->journal('JE2612030001', '2026-12-03', 'LAIN-9', 'FormLain', 'LAIN');
    }

    private function journal(string $number, string $date, string $transaction, string $source, string $note, bool $reversed = false): void
    {
        foreach ([['1301', 100, 0], ['2102', 0, 100]] as [$account, $debit, $credit]) {
            DB::table('trjournaldetail')->insert([
                'journalno' => $number, 'journaldate' => $date, 'tgltransaksi' => $date, 'notransaksi' => $transaction,
                'noakun' => $account, 'deskripsitransaksi' => "{$note} {$account}",
                'debit' => $reversed ? $credit : $debit, 'kredit' => $reversed ? $debit : $credit,
                'trxsource' => $source, 'trxsourcetable' => 't', 'trxsourcetablerid' => 1, 'userid' => 'x',
            ]);
        }
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormJurnal', 'melihat' => true]);
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_a_role_without_the_right_is_refused(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('journals.index'))->assertForbidden();
        $this->get(route('journals.show', ['no' => 'INV/001']))->assertForbidden();
    }

    public function test_the_list_shows_accounts_and_filters_by_source_keeping_journals_whole(): void
    {
        $this->signIn();

        $this->get(route('journals.index', ['sumber' => 'FormPembelian']))->assertOk()
            ->assertSee('1301')->assertSee('PERSEDIAAN OBAT')->assertSee('JE2612010001')->assertDontSee('JE2612030001');
        $this->get(route('journals.index', ['search' => 'hutang', 'sampai' => '2026-12-01']))->assertOk()
            ->assertSee('PERSEDIAAN OBAT')->assertDontSee('JE2612020001');
    }

    public function test_a_transaction_is_traced_from_first_to_last_with_its_balance_per_account(): void
    {
        $this->signIn();

        $response = $this->get(route('journals.show', ['no' => 'INV/001']))->assertOk()
            ->assertSeeInOrder(['JE2612010001', 'JE2612020001', 'Pembatalan', 'Ringkasan per akun'])
            ->assertDontSee('LAIN-9');

        $this->assertSame(
            [['debit' => 100.0, 'kredit' => 100.0], ['debit' => 100.0, 'kredit' => 100.0]],
            $response->viewData('balances')->values()->all(),
        );
        $this->get(route('journals.show', ['no' => 'TIDAK-ADA']))->assertNotFound();
    }
}
