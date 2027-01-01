<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satu no pembayaran untuk satu supplier. Kolom ditambahkan hanya kalau belum ada. */
    public function up(): void
    {
        if (! Schema::hasColumn('trpayment', 'kodesupplier')) {
            Schema::table('trpayment', function (Blueprint $table) {
                $table->string('kodesupplier', 255)->default('');
            });
        }
    }

    public function down(): void {}
};
