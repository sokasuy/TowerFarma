<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormPembelian')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormPembelian',
                'displayname' => 'FORM PEMBELIAN',
                'groupmenucode' => 'mnGroupPembelian',
                'menucode' => 'mnPembelian',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
