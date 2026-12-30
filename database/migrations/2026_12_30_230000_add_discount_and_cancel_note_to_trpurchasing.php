<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kolom punya nilai awal atau boleh kosong, supaya aplikasi desktop tetap bisa menyimpan. */
    public function up(): void
    {
        if (! Schema::hasColumn('trpurchasing', 'potongan')) {
            Schema::table('trpurchasing', function (Blueprint $table) {
                $table->decimal('potongan', 20, 2)->default(0);
            });
        }

        if (! Schema::hasColumn('trpurchasing', 'keterangancancel')) {
            Schema::table('trpurchasing', function (Blueprint $table) {
                $table->string('keterangancancel', 255)->nullable();
            });
        }
    }

    public function down(): void {}
};
