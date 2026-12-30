<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mscoa', 'tgldiscontinue')) {
            Schema::table('mscoa', fn (Blueprint $table) => $table->date('tgldiscontinue')->nullable());
        }
    }

    /**
     * Sengaja kosong: tabel dipakai bersama aplikasi desktop.
     */
    public function down(): void {}
};
