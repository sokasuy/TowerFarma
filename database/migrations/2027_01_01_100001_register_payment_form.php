<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormPembayaran')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormPembayaran',
                'displayname' => 'FORM PEMBAYARAN',
                'groupmenucode' => 'mnGroupPembelian',
                'menucode' => 'mnPembayaran',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
