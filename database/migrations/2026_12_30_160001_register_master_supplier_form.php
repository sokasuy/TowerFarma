<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormMasterSupplier')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormMasterSupplier',
                'displayname' => 'FORM MASTER SUPPLIER',
                'groupmenucode' => 'mnGroupPembelian',
                'submenucode' => 'mnSubMaster',
                'menucode' => 'mnMasterSupplier',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
