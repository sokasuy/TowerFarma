<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hanya untuk test dan instalasi kosong. Di database yang sudah ada, tabel dan kolom ini sudah tersedia.
     */
    public function up(): void
    {
        foreach (['startdate', 'enddate'] as $column) {
            if (! Schema::hasColumn('users', $column)) {
                Schema::table('users', fn (Blueprint $table) => $table->date($column)->nullable());
            }
        }

        if (! Schema::hasTable('msformlist')) {
            Schema::create('msformlist', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('formname', 100);
                $table->string('displayname', 100);
                $table->string('submenucode', 100)->nullable();
                $table->string('menucode', 100);
                $table->string('groupmenucode', 100);
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
            });
        }

        if (! Schema::hasTable('msroleright')) {
            Schema::create('msroleright', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('role', 50);
                $table->string('formname', 100);
                $table->boolean('melihat')->nullable()->default(false);
                $table->boolean('menambah')->nullable()->default(false);
                $table->boolean('memperbaharui')->nullable()->default(false);
                $table->boolean('menghapus')->nullable()->default(false);
                $table->boolean('mencetak')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('superid', 100)->nullable();
                $table->unique(['role', 'formname']);
            });
        }
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}
};
