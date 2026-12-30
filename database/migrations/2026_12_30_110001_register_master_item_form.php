<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormMasterItem')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormMasterItem',
                'displayname' => 'FORM MASTER ITEM',
                'groupmenucode' => 'mnGroupMaster',
                'menucode' => 'mnMasterItem',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
