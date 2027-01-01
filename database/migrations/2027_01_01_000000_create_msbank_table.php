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
        if (! Schema::hasTable('msbank')) {
            Schema::create('msbank', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('registryidbank', 100);
                $table->string('bankname', 50);
                $table->string('norekening', 100);
                $table->string('namapemilik', 200)->nullable();
                $table->string('bankaccount', 25);
                $table->string('bankcharge', 25)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
                $table->unique(['bankname', 'norekening']);
            });
        }
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}
};
