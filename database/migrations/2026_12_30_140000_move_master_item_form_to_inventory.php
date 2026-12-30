<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Master Item pindah ke menu Inventory > Master.
     */
    public function up(): void
    {
        DB::table('msformlist')->where('formname', 'FormMasterItem')->update([
            'groupmenucode' => 'mnGroupInventory',
            'submenucode' => 'mnSubMaster',
        ]);
    }

    public function down(): void {}
};
