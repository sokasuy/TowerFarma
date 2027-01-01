<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Potongan satu faktur bisa dibatalkan; barisnya disimpan sebagai riwayat. */
    public function up(): void
    {
        Schema::table('trpaymentdetail', function (Blueprint $table) {
            if (! Schema::hasColumn('trpaymentdetail', 'cancel')) {
                $table->boolean('cancel')->default(false);
            }

            if (! Schema::hasColumn('trpaymentdetail', 'tglcancel')) {
                $table->date('tglcancel')->nullable();
            }

            if (! Schema::hasColumn('trpaymentdetail', 'keterangancancel')) {
                $table->string('keterangancancel')->nullable();
            }
        });
    }
};
