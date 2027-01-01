<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormMasterBank')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormMasterBank',
                'displayname' => 'FORM MASTER BANK',
                'groupmenucode' => 'mnGroupAkunting',
                'submenucode' => 'mnSubMaster',
                'menucode' => 'mnMasterBank',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
