<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * registryidbank adalah kunci folder lampiran, jadi database juga harus menolak yang kembar.
     */
    public function up(): void
    {
        Schema::table('msbank', function (Blueprint $table) {
            $table->unique('registryidbank', 'msbank_registryidbank_unique');
        });
    }

    public function down(): void
    {
        Schema::table('msbank', function (Blueprint $table) {
            $table->dropUnique('msbank_registryidbank_unique');
        });
    }
};
