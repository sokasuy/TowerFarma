<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();

        DB::table('msgeneral')->insert([
            ['kategori' => 'jenis kelamin', 'kode' => 'F', 'keterangan' => 'WANITA'],
            ['kategori' => 'jenis kelamin', 'kode' => 'M', 'keterangan' => 'PRIA'],
            ['kategori' => 'jenis kelamin', 'kode' => 'L', 'keterangan' => 'KODE SALAH'],
            ['kategori' => 'status', 'kode' => null, 'keterangan' => 'LAJANG'],
            ['kategori' => 'agama', 'kode' => null, 'keterangan' => 'ISLAM'],
            ['kategori' => 'agama', 'kode' => null, 'keterangan' => 'Kristen'],
            ['kategori' => 'gol darah', 'kode' => null, 'keterangan' => 'AB+'],
        ]);
        DB::table('msbranch')->insert(['kodecabang' => 'MAIN', 'namacabang' => 'UTAMA', 'startdate' => '2000-01-01', 'userid' => 'Sari']);
    }

    public function test_only_superusers_and_admins_can_access_employees(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('employees.create'))->assertOk()->assertSee('WANITA');

        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('employees.index'))->assertForbidden();
        $this->post(route('employees.store'), $this->form())->assertForbidden();

        $this->assertDatabaseCount('msemployee', 0);
    }

    public function test_the_idk_number_restarts_when_gender_or_join_date_differs(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            ['PRIA', '2026-03-05'],
            ['PRIA', '2026-03-05'],
            ['WANITA', '2026-03-05'],
            ['PRIA', '2026-03-06'],
        ] as [$gender, $joined]) {
            $this->post(route('employees.store'), $this->form(['jeniskelamin' => $gender, 'tanggalmasuk' => $joined]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(
            ['F2603050000', 'M2603050000', 'M2603050001', 'M2603060000'],
            Employee::query()->orderBy('idk')->pluck('idk')->all(),
        );
    }

    public function test_the_idk_number_continues_after_the_highest_existing_one(): void
    {
        Employee::factory()->create(['idk' => 'M2603050007']);

        $this->actingAs(User::factory()->admin()->create())->post(route('employees.store'), $this->form());

        $this->assertDatabaseHas('msemployee', ['idk' => 'M2603050008']);
    }

    public function test_a_completely_filled_form_is_accepted(): void
    {
        $filled = [
            'nik' => '3201234567890001',
            'nokk' => '3201234567890002',
            'npwp' => '01234567890123456789',
            'nohp' => '081234567890',
            'goldarah' => 'AB+',
            'agama' => 'ISLAM',
            'status' => 'LAJANG',
            'jumlahanak' => '2',
            'kodecabang' => 'MAIN',
        ];
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('employees.store'), $this->form([...$filled, 'bpjstk' => Employee::BPJSTK_PROGRAMS]))
            ->assertSessionHasNoErrors();
        $this->post(route('employees.store'), $this->form(['nohp' => '+6281234567890']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('msemployee', [...$filled, 'idk' => 'M2603050000', 'bpjstk' => 'JHT,JP,JKK,JKM,JKP']);
        $this->assertDatabaseHas('msemployee', ['idk' => 'M2603050001', 'nohp' => '+6281234567890']);
    }

    public function test_only_free_text_is_stored_in_capitals(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']))
            ->post(route('employees.store'), $this->form([
                'nama' => 'budi santoso',
                'email' => 'Budi@Example.com',
                'agama' => 'Kristen',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('msemployee', [
            'nama' => 'BUDI SANTOSO',
            'email' => 'BUDI@EXAMPLE.COM',
            'agama' => 'Kristen',
            'userid' => 'Sari',
            'npwp' => null,
        ]);
    }

    public function test_bpjs_choices_are_stored(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('employees.store'), $this->form([
                'bpjstk' => ['JKM', 'JHT'],
                'bpjskesehatan' => '1',
                'nobpjskesehatan' => '0001234567890',
            ]))
            ->assertSessionHasNoErrors();

        $employee = Employee::query()->sole();
        $this->assertSame('JHT,JKM', $employee->bpjstk);
        $this->assertTrue($employee->bpjskesehatan);
        $this->assertSame('0001234567890', $employee->nobpjskesehatan);
    }

    public function test_the_stop_date_is_the_day_after_the_last_working_day(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('employees.store'), $this->form([
                'statusbekerja' => 'RESIGN',
                'tanggalterakhirbekerja' => '2026-03-31',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-04-01', Employee::query()->sole()->tanggalberhentibekerja?->toDateString());
    }

    public function test_editing_keeps_the_idk_and_clears_values_that_no_longer_apply(): void
    {
        $employee = Employee::factory()->create([
            'idk' => 'M2001010000',
            'statusbekerja' => 'RESIGN',
            'tanggalterakhirbekerja' => '2024-01-31',
            'tanggalberhentibekerja' => '2024-02-01',
            'bpjstk' => 'JHT',
            'bpjskesehatan' => true,
            'nobpjskesehatan' => '123',
        ]);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('employees.edit', $employee))->assertOk()->assertSee('M2001010000');
        $this->put(route('employees.update', $employee), $this->form(['jeniskelamin' => 'WANITA']))
            ->assertRedirect(route('employees.index'));

        $employee->refresh();
        $this->assertSame('M2001010000', $employee->idk);
        $this->assertSame('WANITA', $employee->jeniskelamin);
        $this->assertNull($employee->tanggalterakhirbekerja);
        $this->assertNull($employee->tanggalberhentibekerja);
        $this->assertNull($employee->bpjstk);
        $this->assertNull($employee->nobpjskesehatan);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'nik kosong' => [['nik' => ''], 'nik'],
            'nik 15 digit' => [['nik' => str_repeat('1', 15)], 'nik'],
            'no kk 17 digit' => [['nokk' => str_repeat('1', 17)], 'nokk'],
            'npwp 19 digit' => [['npwp' => str_repeat('1', 19)], 'npwp'],
            'tanggal lahir kosong' => [['tanggallahir' => ''], 'tanggallahir'],
            'tanggal masuk kosong' => [['tanggalmasuk' => ''], 'tanggalmasuk'],
            'jenis kelamin di luar daftar' => [['jeniskelamin' => 'LAIN'], 'jeniskelamin'],
            'jenis kelamin berkode selain F atau M' => [['jeniskelamin' => 'KODE SALAH'], 'jeniskelamin'],
            'status di luar daftar' => [['status' => 'LAIN'], 'status'],
            'agama di luar daftar' => [['agama' => 'LAIN'], 'agama'],
            'no hp bukan seluler' => [['nohp' => '12345'], 'nohp'],
            'email salah' => [['email' => 'budi@contoh'], 'email'],
            'bpjstk di luar daftar' => [['bpjstk' => ['XYZ']], 'bpjstk.0'],
            'bpjs kesehatan tanpa nomor' => [['bpjskesehatan' => '1'], 'nobpjskesehatan'],
            'status bekerja di luar daftar' => [['statusbekerja' => 'CUTI'], 'statusbekerja'],
            'periode di luar daftar' => [['periodepenggajian' => 'HARIAN'], 'periodepenggajian'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $overrides, string $field): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('employees.store'), $this->form($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('msemployee', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'nik' => '-',
            'nama' => 'BUDI',
            'jeniskelamin' => 'PRIA',
            'alamat' => 'JALAN MELATI 1',
            'tanggallahir' => '1995-07-20',
            'tanggalmasuk' => '2026-03-05',
            'nokk' => '-',
            'bpjskesehatan' => '0',
            'statusbekerja' => 'AKTIF',
            'periodepenggajian' => 'BULANAN',
            ...$overrides,
        ];
    }
}
