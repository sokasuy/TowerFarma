<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kolom ditambahkan hanya kalau belum ada (tabel dipakai bersama aplikasi desktop). */
    public function up(): void
    {
        if (! Schema::hasColumn('trpayment', 'nominalkerugian')) {
            Schema::table('trpayment', function (Blueprint $table) {
                $table->decimal('nominalkerugian', 20, 2)->default(0);
                $table->date('tglkerugian')->nullable();
            });
        }

        if (! Schema::hasColumn('trpaymentdetail', 'tglpelunasanfaktur')) {
            Schema::table('trpaymentdetail', function (Blueprint $table) {
                $table->date('tglpelunasanfaktur')->nullable();
            });
        }
    }

    public function down(): void {}
};
