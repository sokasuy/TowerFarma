<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daftarkan form web. Role admin diberi hak atas form yang sebelumnya sudah bisa dibukanya
     * (ditambah Master Cabang), supaya tidak kehilangan akses. Baris yang sudah ada tidak diubah.
     */
    public function up(): void
    {
        $forms = [
            // formname => [displayname, groupmenucode, menucode, hak awal untuk admin]
            'FormMasterKaryawan' => ['FORM MASTER KARYAWAN', 'mnGroupMaster', 'mnMasterKaryawan', true],
            'FormMasterGeneral' => ['FORM MASTER GENERAL', 'mnGroupMaster', 'mnMasterGeneral', true],
            'FormMasterCabang' => ['FORM MASTER CABANG', 'mnGroupMaster', 'mnMasterCabang', true],
            'FormMasterUser' => ['FORM MASTER USER', 'mnGroupAdministrasi', 'mnMasterUser', true],
            'FormMasterRole' => ['FORM MASTER ROLE', 'mnGroupAdministrasi', 'mnMasterRole', true],
            'FormMasterRoleRight' => ['FORM MASTER ROLE RIGHT', 'mnGroupAdministrasi', 'mnMasterRoleRight', false],
            'FormMasterFormList' => ['FORM MASTER FORM LIST', 'mnGroupAdministrasi', 'mnMasterFormList', false],
        ];

        foreach ($forms as $formName => [$displayName, $group, $menu, $grantAdmin]) {
            if (! DB::table('msformlist')->where('formname', $formName)->exists()) {
                DB::table('msformlist')->insert([
                    'formname' => $formName,
                    'displayname' => $displayName,
                    'groupmenucode' => $group,
                    'menucode' => $menu,
                    'userid' => 'system',
                ]);
            }

            if ($grantAdmin && ! DB::table('msroleright')->where(['role' => 'admin', 'formname' => $formName])->exists()) {
                DB::table('msroleright')->insert([
                    'role' => 'admin',
                    'formname' => $formName,
                    'melihat' => true,
                    'menambah' => true,
                    'memperbaharui' => true,
                    'menghapus' => false,
                    'mencetak' => false,
                    'superid' => 'system',
                ]);
            }
        }
    }

    public function down(): void {}
};
