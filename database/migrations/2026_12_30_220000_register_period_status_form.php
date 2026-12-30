<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormPeriodStatus')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormPeriodStatus',
                'displayname' => 'FORM PERIOD STATUS',
                'groupmenucode' => 'mnGroupAkunting',
                'menucode' => 'mnPeriodStatus',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
