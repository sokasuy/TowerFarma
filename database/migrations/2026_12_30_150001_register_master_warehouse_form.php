<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormMasterGudang')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormMasterGudang',
                'displayname' => 'FORM MASTER GUDANG',
                'groupmenucode' => 'mnGroupInventory',
                'submenucode' => 'mnSubMaster',
                'menucode' => 'mnMasterGudang',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
