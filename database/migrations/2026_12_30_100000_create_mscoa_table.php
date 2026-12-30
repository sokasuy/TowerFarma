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
        if (! Schema::hasTable('mscoa')) {
            Schema::create('mscoa', function (Blueprint $table) {
                $table->integer('rid')->nullable();
                $table->string('noakun', 100)->primary();
                $table->string('namaakun', 255);
                $table->string('kelompok', 100);
                $table->string('tipe', 100);
                $table->string('keterangan', 255)->nullable();
                foreach (['neraca', 'labarugi', 'debit', 'kredit', 'discontinue'] as $column) {
                    $table->boolean($column)->default(false);
                }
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
