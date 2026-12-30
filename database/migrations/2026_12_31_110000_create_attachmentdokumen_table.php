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
        if (! Schema::hasTable('attachmentdokumen')) {
            Schema::create('attachmentdokumen', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('jenisdokumen', 100);
                $table->string('nodokumen', 50);
                $table->string('groupdata', 100);
                $table->boolean('ispublic')->default(false);
                $table->string('keterangan', 255)->nullable();
                $table->string('pathtofile', 1000)->unique();
                $table->string('namafile', 255);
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
