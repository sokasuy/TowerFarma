<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('msformlist')->where('formname', 'FormHpp')->exists()) {
            DB::table('msformlist')->insert([
                'formname' => 'FormHpp',
                'displayname' => 'FORM HPP',
                'groupmenucode' => 'mnGroupInventory',
                'menucode' => 'mnHpp',
                'userid' => 'system',
            ]);
        }
    }

    public function down(): void {}
};
