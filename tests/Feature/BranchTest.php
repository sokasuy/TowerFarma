<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\General;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        General::create(['kategori' => 'kota', 'keterangan' => 'Surabaya']);
        General::create(['kategori' => 'provinsi', 'keterangan' => 'Jawa Timur']);
        Branch::create(['kodecabang' => 'MAIN', 'namacabang' => 'UTAMA', 'startdate' => '2000-01-01', 'userid' => 'x']);
    }

    /**
     * @return array<string, string>
     */
    private function input(): array
    {
        return [
            'kodecabang' => 'sby', 'namacabang' => 'surabaya barat', 'kota' => 'Surabaya', 'provinsi' => 'Jawa Timur',
            'telepon' => '0315678901', 'email' => 'SBY@Example.com', 'startdate' => Branch::today(),
        ];
    }

    public function test_a_branch_is_stored_with_dropdown_casing_kept(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']))
            ->post(route('branches.store'), $this->input())
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseHas('msbranch', [
            'kodecabang' => 'SBY', 'namacabang' => 'SURABAYA BARAT', 'kota' => 'Surabaya', 'provinsi' => 'Jawa Timur',
            'email' => 'sby@example.com', 'enddate' => null, 'userid' => 'Sari',
        ]);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'nama kembar' => [['namacabang' => 'Utama'], 'namacabang'],
            'kode kembar' => [['kodecabang' => 'main'], 'kodecabang'],
            'kota tidak dikenal' => [['kota' => 'SURABAYA'], 'kota'],
            'telepon salah' => [['telepon' => '12345'], 'telepon'],
            'email salah' => [['email' => 'bukan-email'], 'email'],
            'mulai kosong' => [['startdate' => ''], 'startdate'],
            'mulai lampau' => [['startdate' => '2000-01-01'], 'startdate'],
            'selesai sebelum mulai' => [['enddate' => '2000-01-01'], 'enddate'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('branches.store'), [...$this->input(), ...$input])
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('msbranch', 1);
    }

    public function test_an_old_start_date_can_stay_on_edit_and_area_is_left_alone(): void
    {
        $branch = Branch::sole();
        $branch->forceFill(['area' => 'TIMUR'])->save();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('branches.update', $branch), ['namacabang' => 'utama', 'startdate' => '2000-01-01', 'kodecabang' => 'LAIN'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseHas('msbranch', ['kodecabang' => 'MAIN', 'area' => 'TIMUR']);
    }

    public function test_only_active_branches_are_offered_plus_the_current_one(): void
    {
        Branch::create(['kodecabang' => 'OLD', 'namacabang' => 'LAMA', 'startdate' => '2000-01-01', 'enddate' => '2000-12-31', 'userid' => 'x']);

        $this->assertSame(['MAIN'], array_keys(Branch::choices()));
        $this->assertSame(['MAIN', 'OLD'], array_keys(Branch::choices('OLD')));
    }
}
