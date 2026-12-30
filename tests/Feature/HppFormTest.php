<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HppFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_form_shows_the_carried_qty_hpp_and_value_next_to_the_months_detail(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormHpp', 'melihat' => true]);
        DB::table('msitem')->insert(['kodeitem' => 'PCT', 'namaitem' => 'PARACETAMOL', 'kodetipe' => 'PJ', 'kodekategori' => 'B', 'kodejenis' => 'O', 'stockable' => true, 'userid' => 'x']);
        DB::table('trtransactionmaterial')->insert(['tanggal' => '2026-11-30', 'kodecabang' => 'Wes', 'kodegudang' => 'G1', 'kodeitem' => 'PCT', 'qtyfactor' => 1, 'qty' => 10, 'trxsource' => 'STOK AWAL', 'trxsourcetable' => 'STOK AWAL', 'trxsourcetablerid' => 0, 'userid' => 'x']);

        foreach ([['NOV-26', '2026-11-01', '2026-11-30', 1000], ['DEC-26', '2026-12-01', '2026-12-31', 1500]] as [$period, $start, $end, $hpp]) {
            DB::table('trhpp')->insert(['kodeitem' => 'PCT', 'periodname' => $period, 'periodstart' => $start, 'periodend' => $end, 'hpp' => $hpp, 'userid' => 'x']);
        }

        DB::table('trhppdetail')->insert(['kodeitem' => 'PCT', 'periodname' => 'DEC-26', 'qty' => 10, 'nilai' => 2000, 'total' => 20000, 'trxsource' => 'FormPembelian', 'trxsourcetable' => 'trpurchasingdetail', 'trxsourcetablerid' => 99, 'userid' => 'x']);
        $december = DB::table('trhpp')->where('periodname', 'DEC-26')->value('rid');
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('hpp.index', ['search' => 'paracet']))->assertOk()->assertSee(['DEC-26', 'NOV-26', '1.500,00']);
        $this->get(route('hpp.show', $december))->assertOk()
            ->assertSeeInOrder(['NOV-26', '10,00', '1.000,00', '10.000,00', '20.000,00'])
            ->assertSee('30.000,00 / 20,00 =', false)
            ->assertDontSee('tidak sama dengan hasil hitungan');

        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('hpp.index'))->assertForbidden();
        $this->get(route('hpp.show', $december))->assertForbidden();
    }
}
