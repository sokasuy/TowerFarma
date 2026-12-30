<?php

namespace Tests\Feature;

use App\Models\Manufacturer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ManufacturerTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = ['namapabrik' => 'kimia farma', 'discontinue' => '0'];

    private function signIn(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormMasterPabrik', 'melihat' => true, 'menambah' => true, 'memperbaharui' => true]);
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    private function manufacturer(): Manufacturer
    {
        return Manufacturer::create(['namapabrik' => 'DEXA', 'userid' => 'x']);
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $manufacturer = $this->manufacturer();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('manufacturers.index'))->assertForbidden();
        $this->post(route('manufacturers.store'), self::VALID)->assertForbidden();

        DB::table('msroleright')->insert(['role' => 'kasir', 'formname' => 'FormMasterPabrik', 'melihat' => true]);
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get(route('dashboard'))->assertSeeInOrder(['Pembelian', 'Master', 'Master Pabrik']);
        $this->get(route('manufacturers.edit', $manufacturer))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('manufacturers.update', $manufacturer), self::VALID)->assertForbidden();
        $this->assertDatabaseCount('msmanufacturer', 1);
    }

    public function test_the_discontinue_date_is_filled_today_kept_on_resave_and_cleared(): void
    {
        $this->signIn();
        // 20.00 UTC sudah tanggal 2 di WIB.
        $this->travelTo('2026-03-01 20:00:00');

        $this->get(route('manufacturers.create'))->assertOk();
        $this->post(route('manufacturers.store'), [...self::VALID, 'discontinue' => '1'])->assertRedirect(route('manufacturers.index'));
        $manufacturer = Manufacturer::sole();
        $this->assertSame(['KIMIA FARMA', '2026-03-02', 'Sari'], [$manufacturer->namapabrik, $manufacturer->tgldiscontinue?->toDateString(), $manufacturer->userid]);

        $this->travelTo('2026-04-10 03:00:00');
        $this->put(route('manufacturers.update', $manufacturer), [...self::VALID, 'discontinue' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('2026-03-02', $manufacturer->refresh()->tgldiscontinue?->toDateString());

        $this->put(route('manufacturers.update', $manufacturer), self::VALID)->assertSessionHasNoErrors();
        $this->assertNull($manufacturer->refresh()->tgldiscontinue);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNames(): array
    {
        return ['kembar beda huruf dan spasi' => [' dexa '], 'kosong' => [''], 'terlalu panjang' => [str_repeat('a', 256)]];
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_names_are_rejected(string $name): void
    {
        $this->signIn();
        $this->manufacturer();

        $this->post(route('manufacturers.store'), [...self::VALID, 'namapabrik' => $name])->assertSessionHasErrors('namapabrik');

        $this->assertDatabaseCount('msmanufacturer', 1);
    }

    public function test_an_existing_name_cannot_be_taken_on_update(): void
    {
        $this->signIn();
        $this->manufacturer();
        $second = Manufacturer::create(['namapabrik' => 'KALBE', 'userid' => 'x']);

        $this->put(route('manufacturers.update', $second), [...self::VALID, 'namapabrik' => 'Dexa'])->assertSessionHasErrors('namapabrik');
    }
}
