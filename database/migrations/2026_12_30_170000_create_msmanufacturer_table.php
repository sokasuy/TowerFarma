<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel hanya dibuat untuk test dan instalasi kosong; di database yang sudah ada tabel ini milik aplikasi desktop.
     */
    public function up(): void
    {
        if (! Schema::hasTable('msmanufacturer')) {
            Schema::create('msmanufacturer', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('namapabrik', 255)->nullable();
                $table->boolean('discontinue')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
            });
        }

        if (! Schema::hasColumn('msmanufacturer', 'tgldiscontinue')) {
            Schema::table('msmanufacturer', fn (Blueprint $table) => $table->date('tgldiscontinue')->nullable());
        }
    }

    /**
     * Sengaja kosong: tabel dipakai bersama aplikasi desktop.
     */
    public function down(): void {}
};
