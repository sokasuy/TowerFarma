<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormMasterPabrik')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormMasterPabrik',
                'displayname' => 'FORM MASTER PABRIK',
                'groupmenucode' => 'mnGroupPembelian',
                'submenucode' => 'mnSubMaster',
                'menucode' => 'mnMasterPabrik',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
