<?php

use App\Models\Purchasing;
use App\Models\UnitConversion;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satuan stok, jatuh tempo, dan tanggal lunas. Di database lama kolomnya sudah ditambahkan manual. */
    public function up(): void
    {
        $this->add('trpurchasingdetail', 'satuanstok', fn (Blueprint $table) => $table->string('satuanstok', 25)->nullable());
        $this->add('trpurchasingdetail', 'konversi', fn (Blueprint $table) => $table->decimal('konversi', 20, 4)->nullable());
        $this->add('trpurchasingdetail', 'qtystok', fn (Blueprint $table) => $table->decimal('qtystok', 20, 4)->nullable());
        $this->add('trtransactionmaterial', 'satuan', fn (Blueprint $table) => $table->string('satuan', 25)->nullable());
        $this->add('mssupplier', 'jatuhtempo', fn (Blueprint $table) => $table->smallInteger('jatuhtempo')->nullable());
        $this->add('trpurchasing', 'jatuhtempo', fn (Blueprint $table) => $table->smallInteger('jatuhtempo')->nullable());
        $this->add('trpurchasing', 'tgljatuhtempo', fn (Blueprint $table) => $table->date('tgljatuhtempo')->nullable());
        $this->add('trpurchasing', 'tgllunas', fn (Blueprint $table) => $table->date('tgllunas')->nullable());

        $this->fillStockUnits();
        $this->fillDueDates();
        $this->fillSettledDates();
    }

    private function add(string $table, string $column, Closure $definition): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }

    /** Data lama: hanya baris yang masih kosong. */
    private function fillStockUnits(): void
    {
        $mainUnits = DB::table('msitemunit')->where('utama', true)->pluck('satuan', 'kodeitem');

        foreach ($mainUnits as $item => $unit) {
            DB::table('trtransactionmaterial')->where('kodeitem', $item)->whereNull('satuan')->update(['satuan' => $unit]);
        }

        foreach (DB::table('trpurchasingdetail')->where('stockable', true)->whereNull('satuanstok')->get() as $row) {
            $factor = UnitConversion::factorToMainUnit($row->kodeitem, $row->satuan);

            if ($factor === null) {
                continue;
            }

            DB::table('trpurchasingdetail')->where('rid', $row->rid)->update([
                'satuanstok' => $mainUnits[$row->kodeitem],
                'konversi' => (string) BigDecimal::of($factor[0])->dividedBy($factor[1], 4, RoundingMode::HalfUp),
                'qtystok' => (string) BigDecimal::of((string) $row->qty)->multipliedBy($factor[0])->dividedBy($factor[1], 2, RoundingMode::HalfUp),
            ]);
        }
    }

    private function fillDueDates(): void
    {
        $terms = DB::table('mssupplier')->whereNotNull('jatuhtempo')->pluck('jatuhtempo', 'kodesupplier');

        foreach (DB::table('trpurchasing')->whereNull('jatuhtempo')->get(['rid', 'kodesupplier', 'tglfaktur']) as $row) {
            if (isset($terms[$row->kodesupplier])) {
                DB::table('trpurchasing')->where('rid', $row->rid)->update([
                    'jatuhtempo' => $terms[$row->kodesupplier],
                    'tgljatuhtempo' => Purchasing::dueDate(substr((string) $row->tglfaktur, 0, 10), $terms[$row->kodesupplier]),
                ]);
            }
        }
    }

    private function fillSettledDates(): void
    {
        $settled = DB::table('trhutang')->where('nominalbayar', '>', 0)->whereColumn('nominalbayar', '>=', 'nominalfaktur')->pluck('nofaktur');

        foreach ($settled as $number) {
            DB::table('trpurchasing')->where('nofaktur', $number)->where('cancel', false)->whereNull('tgllunas')
                ->update(['tgllunas' => Purchasing::settledDate($number)]);
        }
    }
};
