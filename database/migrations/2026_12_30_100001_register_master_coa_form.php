<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormMasterCOA')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormMasterCOA',
                'displayname' => 'FORM MASTER COA',
                'groupmenucode' => 'mnGroupAkunting',
                'submenucode' => 'mnSubMaster',
                'menucode' => 'mnMasterCOA',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
