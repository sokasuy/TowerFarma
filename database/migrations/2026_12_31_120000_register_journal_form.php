<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormJurnal')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormJurnal',
                'displayname' => 'FORM JURNAL',
                'groupmenucode' => 'mnGroupAkunting',
                'menucode' => 'mnJurnal',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
