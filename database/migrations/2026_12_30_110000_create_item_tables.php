<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hanya untuk test dan instalasi kosong. Di database yang sudah ada, tabel ini milik aplikasi desktop.
     */
    public function up(): void
    {
        if (! Schema::hasTable('msitem')) {
            Schema::create('msitem', function (Blueprint $table) {
                $table->integer('rid')->nullable();
                $table->string('kodeitem', 255)->primary();
                $table->string('namaitem', 255);
                $table->string('kodetipe', 25);
                $table->string('kodekategori', 25);
                $table->string('kodejenis', 25);
                $table->boolean('stockable')->default(false);
                $table->boolean('discontinue')->default(false);
                $table->date('tgldiscontinue')->nullable();
                $table->string('noakunpersediaan', 25)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
            });
        }

        if (! Schema::hasTable('msitemunit')) {
            Schema::create('msitemunit', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('kodeitem', 255);
                $table->string('satuan', 25);
                $table->boolean('utama')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
            });
        }

        if (! Schema::hasTable('msconversionunit')) {
            Schema::create('msconversionunit', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('kodeitem', 255);
                $table->decimal('qtyasal', 20, 4);
                $table->string('satuanasal', 25);
                $table->decimal('qtytujuan', 20, 4);
                $table->string('satuantujuan', 25);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
            });
        }
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}
};
