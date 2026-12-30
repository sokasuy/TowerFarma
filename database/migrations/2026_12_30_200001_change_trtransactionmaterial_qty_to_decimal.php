<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Qty pembelian boleh 2 angka di belakang koma, sedangkan kolom aslinya bigint. */
    public function up(): void
    {
        Schema::table('trtransactionmaterial', function (Blueprint $table) {
            $table->decimal('qty', 20, 2)->change();
        });
    }

    public function down(): void {}
};
