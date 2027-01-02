<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hanya untuk test dan instalasi kosong. Di database yang sudah ada, tabel ini milik aplikasi desktop.
     * rid memakai serial mentah karena primary key tabel-tabel ini bukan rid.
     */
    public function up(): void
    {
        $this->create('attachmentkaryawan', function (Blueprint $table) {
            $table->rawColumn('rid', 'serial');
            $table->string('idk', 20);
            $table->string('nip', 30)->nullable();
            $table->string('nama', 200);
            $table->string('groupdata', 100);
            $table->boolean('ispublic')->default(false);
            $table->string('keterangan', 255)->nullable();
            $table->string('pathtofile', 1000)->primary();
            $table->string('namafile', 200);
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('userid', 25);
        });

        $this->create('mscustomvalueset', function (Blueprint $table) {
            $table->rawColumn('rid', 'serial');
            $table->string('groupname', 100);
            $table->string('value', 50);
            $table->string('display', 100)->nullable();
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('userid', 25)->default('Yusak');
            $table->primary(['groupname', 'value']);
        });

        $this->create('msrequestlist', function (Blueprint $table) {
            $table->rawColumn('rid', 'serial');
            $table->string('requestcode', 100);
            $table->string('requestname', 150)->primary();
            $table->string('requestdescription', 255);
            $table->string('requestgroup', 50);
            $table->string('requesttype', 20);
            $table->text('requestquery');
            $table->boolean('discontinue')->default(false);
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('userid', 25)->default('Yusak');
        });

        $this->create('msrolerequestaccess', function (Blueprint $table) {
            $table->rawColumn('rid', 'serial');
            $table->string('role', 100);
            $table->string('requestname', 150);
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('superid', 100)->nullable();
            $table->primary(['role', 'requestname']);
        });

        $this->create('msuser', function (Blueprint $table) {
            $table->rawColumn('rid', 'smallserial');
            $table->string('userid', 25)->primary();
            $table->string('passwd', 255);
            $table->boolean('superuser')->nullable()->default(false);
            $table->boolean('block')->nullable()->default(false);
            $table->string('employeeid', 50)->nullable();
            $table->string('role', 50)->nullable();
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('superid', 100)->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->date('startdate')->nullable();
            $table->date('enddate')->nullable();
        });

        $this->create('msuseraccess', function (Blueprint $table) {
            $table->rawColumn('rid', 'serial');
            $table->string('userid', 25);
            $table->string('kodecabang', 100);
            $table->boolean('discontinue')->default(false);
            $table->boolean('tobedel')->default(false);
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('superid', 100)->nullable();
            $table->primary(['userid', 'kodecabang']);
        });

        $this->create('msvalueset', function (Blueprint $table) {
            $table->rawColumn('rid', 'serial');
            $table->string('valueset', 100)->primary();
            $table->string('valuemember', 50);
            $table->string('displaymember', 50);
            $table->text('recordquery')->nullable()->comment('Belum dipakai, belum nemu caranya');
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('userid', 25)->default('Yusak');
        });
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}

    private function create(string $name, Closure $columns): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $columns);
        }
    }
};
