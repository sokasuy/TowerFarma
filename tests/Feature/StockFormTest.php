<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_is_summed_per_item_and_warehouse_and_needs_the_right(): void
    {
        DB::table('msroleright')->insert(['role' => 'admin', 'formname' => 'FormStok', 'melihat' => true]);
        DB::table('msitem')->insert(['kodeitem' => 'PCT', 'namaitem' => 'PARACETAMOL', 'kodetipe' => 'PJ', 'kodekategori' => 'B', 'kodejenis' => 'O', 'stockable' => true, 'userid' => 'x']);
        DB::table('msitemunit')->insert(['kodeitem' => 'PCT', 'satuan' => 'STR', 'utama' => true, 'userid' => 'x']);
        DB::table('mswarehouse')->insert([
            ['kodecabang' => 'Wes', 'kodegudang' => 'G1', 'namagudang' => 'GUDANG SATU', 'userid' => 'x'],
            ['kodecabang' => 'Wes', 'kodegudang' => 'G2', 'namagudang' => 'GUDANG DUA', 'userid' => 'x'],
        ]);

        foreach ([['G1', 1, 10], ['G1', -1, 3], ['G2', 1, 5]] as [$warehouse, $factor, $qty]) {
            DB::table('trtransactionmaterial')->insert(['tanggal' => '2026-12-01', 'kodecabang' => 'Wes', 'kodegudang' => $warehouse, 'kodeitem' => 'PCT', 'qtyfactor' => $factor, 'qty' => $qty, 'trxsource' => 'x', 'trxsourcetable' => 'x', 'trxsourcetablerid' => 0, 'userid' => 'x']);
        }

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('stock.index'))->assertOk()->assertSeeInOrder(['GUDANG DUA', '5,00', 'STR'])->assertSeeInOrder(['GUDANG SATU', '7,00']);
        $this->get(route('stock.index', ['gudang' => 'Wes|G1', 'search' => 'paracet']))->assertOk()->assertSee('7,00')->assertDontSee('5,00');

        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('stock.index'))->assertForbidden();
    }
}
