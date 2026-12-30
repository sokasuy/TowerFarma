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
        if (! Schema::hasTable('mswarehouse')) {
            Schema::create('mswarehouse', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('kodecabang', 50);
                $table->string('kodegudang', 50);
                $table->string('namagudang', 255);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
                $table->unique(['kodecabang', 'kodegudang']);
            });
        }
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}
};
