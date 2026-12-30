<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabel dipakai bersama aplikasi desktop; dibuat hanya kalau belum ada (tes dan instalasi kosong). */
    public function up(): void
    {
        $this->create('trpurchasing', function (Blueprint $table) {
            $table->increments('rid');
            $table->string('nofaktur', 100);
            $table->date('tglfaktur');
            $table->decimal('nominalfaktur', 20, 2);
            $table->string('kodesupplier', 255);
            $table->string('kodecabang', 25);
            $table->string('kodegudang', 25);
            $table->string('keterangan', 255)->nullable();
            $table->string('noakun', 25);
        });

        $this->create('trpurchasingdetail', function (Blueprint $table) {
            $table->bigIncrements('rid');
            $table->string('nofaktur', 50);
            $table->string('kodeitem', 255);
            $table->string('namaitem', 255);
            $table->decimal('qty', 20, 2);
            $table->string('satuan', 25);
            $table->boolean('stockable')->default(false);
            $table->decimal('harga', 20, 2);
            $table->decimal('total', 20, 2);
            $table->string('namapabrik', 255)->nullable();
            $table->string('noakundistribusi', 25);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('tobedel')->default(false);
        });

        $this->create('trhutang', function (Blueprint $table) {
            $table->increments('rid');
            $table->string('nofaktur', 100);
            $table->date('tglfaktur');
            $table->decimal('nominalfaktur', 20, 2);
            $table->decimal('nominalbayar', 20, 2)->nullable();
        });

        $this->create('trtransactionmaterial', function (Blueprint $table) {
            $table->bigIncrements('rid');
            $table->date('tanggal');
            $table->string('kodecabang', 50);
            $table->string('kodegudang', 50);
            $table->string('kodeitem', 255);
            $table->smallInteger('qtyfactor');
            $table->bigInteger('qty');
            $this->source($table);
        });

        $this->create('trhpp', function (Blueprint $table) {
            $table->increments('rid');
            $table->string('kodeitem', 255);
            $table->string('periodname', 100);
            $table->date('periodstart');
            $table->date('periodend');
            $table->decimal('hpp', 20, 2);
        });

        $this->create('trhppdetail', function (Blueprint $table) {
            $table->bigIncrements('rid');
            $table->string('kodeitem', 255);
            $table->string('periodname', 100);
            $table->decimal('qty', 20, 2);
            $table->decimal('nilai', 20, 2);
            $table->decimal('total', 20, 2);
            $this->source($table);
        });
    }

    public function down(): void {}

    private function create(string $name, Closure $columns): void
    {
        if (Schema::hasTable($name)) {
            return;
        }

        Schema::create($name, function (Blueprint $table) use ($columns) {
            $columns($table);
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('userid', 25);
        });
    }

    private function source(Blueprint $table): void
    {
        $table->string('trxsource', 255);
        $table->string('trxsourcetable', 100);
        $table->bigInteger('trxsourcetablerid');
    }
};
