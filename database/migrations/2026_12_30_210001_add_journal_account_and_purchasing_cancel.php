<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kolom tambahan boleh kosong atau punya nilai awal, supaya aplikasi desktop tetap bisa menyimpan. */
    public function up(): void
    {
        if (! Schema::hasColumn('trjournaldetail', 'noakun')) {
            Schema::table('trjournaldetail', function (Blueprint $table) {
                $table->string('noakun', 25)->nullable();
            });
        }

        if (! Schema::hasColumn('trpurchasing', 'cancel')) {
            Schema::table('trpurchasing', function (Blueprint $table) {
                $table->boolean('cancel')->default(false);
                $table->date('tglcancel')->nullable();
            });
        }
    }

    public function down(): void {}
};
