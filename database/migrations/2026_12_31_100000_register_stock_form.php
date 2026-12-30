<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormStok')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormStok',
                'displayname' => 'FORM STOK',
                'groupmenucode' => 'mnGroupInventory',
                'menucode' => 'mnStok',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
