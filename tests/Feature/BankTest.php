<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Bank;
use App\Models\Coa;
use App\Models\General;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BankTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = ['bankname' => 'Bca', 'norekening' => '012-345 6789', 'namapemilik' => 'toko', 'bankaccount' => '1105', 'bankcharge' => '6502'];

    protected function setUp(): void
    {
        parent::setUp();

        General::create(['kategori' => General::BANK, 'keterangan' => 'Bca', 'userid' => 'x']);

        $accounts = [
            ['1100', 'KAS & BANK', 'ASET', 'HEADER', false],
            ['1105', 'BANK BCA', 'ASET', 'DETAIL', false],
            ['1106', 'BANK LAMA', 'ASET', 'DETAIL', true],
            ['1301', 'PERSEDIAAN', 'ASET', 'DETAIL', false],
            ['6501', 'PROMOSI', 'BEBAN OPERASIONAL', 'DETAIL', false],
            ['6502', 'ADMIN BANK', 'BEBAN OPERASIONAL', 'DETAIL', false],
        ];

        foreach ($accounts as [$noakun, $namaakun, $kelompok, $tipe, $discontinue]) {
            Coa::create(compact('noakun', 'namaakun', 'kelompok', 'tipe', 'discontinue') + [
                'debit' => true, 'kredit' => false, 'neraca' => true, 'labarugi' => false, 'userid' => 'x',
            ]);
        }
    }

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterBank', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    private function bank(): Bank
    {
        return Bank::create(['registryidbank' => '012789', 'bankname' => 'BCA', 'norekening' => '0123456789', 'bankaccount' => '1105', 'userid' => 'x']);
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $bank = $this->bank();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('banks.index'))->assertForbidden();
        $this->post(route('banks.store'), self::VALID)->assertForbidden();
        $this->get(route('banks.attachments.index', $bank))->assertForbidden();

        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormMasterBank', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('dashboard'))->assertSeeInOrder(['Akunting', 'Master', 'Master Bank']);
        $this->get(route('banks.index'))->assertOk()->assertSee('1105 - BANK BCA');
        $this->get(route('banks.edit', $bank))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('banks.update', $bank), self::VALID)->assertForbidden();
    }

    public function test_the_registry_id_comes_from_the_first_and_last_three_digits(): void
    {
        $this->signIn();

        $this->get(route('banks.create'))->assertOk()->assertSee('1105 - BANK BCA')->assertDontSee('BANK LAMA')->assertDontSee('PERSEDIAAN');
        $this->post(route('banks.store'), [...self::VALID, 'registryidbank' => 'palsu'])->assertRedirect(route('banks.index'));

        $this->assertDatabaseHas('msbank', [
            'registryidbank' => '012789', 'bankname' => 'Bca', 'norekening' => '0123456789',
            'namapemilik' => 'TOKO', 'bankaccount' => '1105', 'bankcharge' => '6502', 'userid' => 'Sari',
        ]);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'nama bank kosong' => [['bankname' => ''], 'bankname'],
            'nama bank di luar msgeneral' => [['bankname' => 'MANDIRI'], 'bankname'],
            'rekening kurang dari 6 digit' => [['norekening' => '12345'], 'norekening'],
            'rekening berhuruf' => [['norekening' => '12345abc'], 'norekening'],
            'registry id kembar' => [['norekening' => '012999789'], 'registryidbank'],
            'akun header' => [['bankaccount' => '1100'], 'bankaccount'],
            'akun discontinue' => [['bankaccount' => '1106'], 'bankaccount'],
            'akun bukan 11' => [['bankaccount' => '1301'], 'bankaccount'],
            'akun bank kosong' => [['bankaccount' => ''], 'bankaccount'],
            'bank charge selain 6502' => [['bankcharge' => '6501'], 'bankcharge'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        $this->signIn();
        $this->bank();

        $this->post(route('banks.store'), [...self::VALID, 'norekening' => '555000111', ...$input])->assertSessionHasErrors($field);

        $this->assertDatabaseCount('msbank', 1);
    }

    public function test_a_taken_registry_id_can_be_typed_by_the_user(): void
    {
        $this->signIn();
        $this->bank();
        $input = [...self::VALID, 'norekening' => '012999789'];

        $this->get(route('banks.create'))->assertDontSee('id="registry-warning"', false);
        $this->from(route('banks.create'))->followingRedirects()->post(route('banks.store'), $input)->assertSee('id="registry-warning"', false);
        $this->post(route('banks.store'), [...$input, 'registryidbank' => ' bca  dua '])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('msbank', ['registryidbank' => 'BCA DUA', 'norekening' => '012999789']);

        $this->post(route('banks.store'), [...self::VALID, 'norekening' => '012888789', 'registryidbank' => 'Bca Dua'])->assertSessionHasErrors('registryidbank');
        $this->assertDatabaseCount('msbank', 2);
    }

    public function test_the_same_account_cannot_be_saved_twice_for_a_bank(): void
    {
        $this->signIn();
        $this->post(route('banks.store'), self::VALID)->assertSessionHasNoErrors();
        $this->post(route('banks.store'), [...self::VALID, 'norekening' => '999000111'])->assertSessionHasNoErrors();

        $this->post(route('banks.store'), [...self::VALID, 'registryidbank' => 'LAIN'])->assertSessionHasErrors('norekening');
        $this->put(route('banks.update', Bank::query()->where('norekening', '999000111')->sole()), self::VALID)->assertSessionHasErrors('norekening');

        $this->assertDatabaseCount('msbank', 2);

        General::create(['kategori' => General::BANK, 'keterangan' => 'Mandiri', 'userid' => 'x']);
        $this->post(route('banks.store'), [...self::VALID, 'bankname' => 'Mandiri', 'registryidbank' => 'LAIN'])->assertSessionHasNoErrors();
    }

    public function test_the_database_refuses_a_duplicate_registry_id(): void
    {
        $this->bank();

        $this->expectException(UniqueConstraintViolationException::class);

        Bank::create(['registryidbank' => '012789', 'bankname' => 'LAIN', 'norekening' => '1', 'bankaccount' => '1105', 'userid' => 'x']);
    }

    public function test_changing_the_account_number_keeps_the_registry_id_and_attachments(): void
    {
        Storage::fake('attachment');
        $this->signIn();
        $bank = $this->bank();
        $this->post(route('banks.attachments.upload', $bank), ['file' => UploadedFile::fake()->create('a.pdf', 10), 'name' => 'buku'])->assertCreated();

        $this->put(route('banks.update', $bank), [...self::VALID, 'norekening' => '999000111', 'registryidbank' => 'LAIN'])->assertRedirect(route('banks.index'));

        $this->assertDatabaseHas('msbank', ['registryidbank' => '012789', 'norekening' => '999000111']);
        $attachment = Attachment::query()->sole();
        $this->assertSame('012789', $attachment->kode);
        Storage::disk('attachment')->assertExists('attachmentmaster/FormMasterBank/012789/buku.pdf');
        $this->get(route('banks.attachments.show', [$bank, $attachment->rid]))->assertOk();
    }

    public function test_an_account_used_by_a_bank_is_reported_as_in_use(): void
    {
        $this->bank()->update(['bankcharge' => '6502']);

        $this->assertSame(['Master Bank (akun bank)'], Coa::findOrFail('1105')->usedBy());
        $this->assertSame(['Master Bank (akun bank charge)'], Coa::findOrFail('6502')->usedBy());
    }

    public function test_the_account_of_a_bank_used_by_a_transaction_cannot_change(): void
    {
        $this->signIn();
        $bank = $this->bank();
        DB::table('mscoa')->insert(['noakun' => '1199', 'namaakun' => 'BANK LAIN', 'kelompok' => 'ASET', 'tipe' => 'DETAIL', 'debit' => true, 'kredit' => false, 'userid' => 'x']);
        DB::table('trpayment')->insert(['nopembayaran' => 'PAY2612100001', 'tglpembayaran' => '2026-12-10', 'registryidbank' => $bank->registryidbank, 'kodesupplier' => 'DX', 'nominalpembayaran' => 1, 'cancel' => true, 'userid' => 'x']);
        $input = [...self::VALID, 'norekening' => $bank->norekening, 'bankaccount' => '1199'];

        $this->put(route('banks.update', $bank), $input)->assertSessionHasErrors('bankaccount');
        $this->get(route('banks.edit', $bank))->assertOk()->assertSee('akun bank tidak bisa diganti')->assertDontSee('BANK LAIN');
        $this->put(route('banks.update', $bank), [...$input, 'bankaccount' => $bank->bankaccount])->assertSessionHasNoErrors();
    }
}
