<?php

use App\Models\Attachment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Lampiran yang sudah tersimpan dengan path lengkap dijadikan path dari root project.
     */
    public function up(): void
    {
        foreach (DB::table('attachmentmaster')->get(['pathtofile']) as $row) {
            $path = Attachment::storedPath($row->pathtofile);

            if ($path !== $row->pathtofile) {
                DB::table('attachmentmaster')->where('pathtofile', $row->pathtofile)->update(['pathtofile' => $path]);
            }
        }
    }

    public function down(): void {}
};
