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
        if (! Schema::hasTable('mssupplier')) {
            Schema::create('mssupplier', function (Blueprint $table) {
                $table->integer('rid')->nullable();
                $table->string('kodesupplier', 255)->primary();
                $table->string('namasupplier', 255);
                $table->string('alamatsupplier', 255)->nullable();
                $table->string('contactperson', 100)->nullable();
                $table->string('telepon', 100)->nullable();
                $table->string('email', 100)->nullable();
                $table->boolean('discontinue')->default(false);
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
