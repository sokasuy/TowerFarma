<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabel dan kolom ini sudah ada di database bersama aplikasi desktop; dibuat hanya kalau belum ada. */
    public function up(): void
    {
        if (! Schema::hasTable('msitemexpirydate')) {
            Schema::create('msitemexpirydate', function (Blueprint $table) {
                $table->bigIncrements('rid');
                $table->string('kodeitem', 255);
                $table->date('tglexpired');
                $table->string('nofaktur', 200);
                $table->boolean('cancelled')->default(false);
                $table->date('tglcancel')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
                $table->unique(['kodeitem', 'tglexpired', 'nofaktur']);
            });
        }

        if (! Schema::hasColumn('trpurchasingdetail', 'tglexpired')) {
            Schema::table('trpurchasingdetail', fn (Blueprint $table) => $table->date('tglexpired')->nullable());
        }
    }

    public function down(): void
    {
        // Tidak menghapus: datanya dipakai aplikasi desktop.
    }
};
