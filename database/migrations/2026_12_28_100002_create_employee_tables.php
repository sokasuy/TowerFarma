<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hanya untuk test dan instalasi kosong. Di database yang sudah ada, tabel ini milik aplikasi desktop.
     */
    public function up(): void
    {
        if (! Schema::hasTable('msgeneral')) {
            Schema::create('msgeneral', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('kategori', 50);
                $table->string('kode', 100)->nullable();
                $table->string('keterangan', 255);
                $table->smallInteger('faktorqty')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25)->nullable();
                $table->unique(['kategori', 'keterangan']);
            });
        }

        if (! Schema::hasTable('msgeneralcategorylist')) {
            Schema::create('msgeneralcategorylist', function (Blueprint $table) {
                $table->integer('rid')->nullable();
                $table->string('kategori', 50)->primary();
                $table->boolean('locked')->nullable()->default(false);
            });
        }

        if (! Schema::hasTable('msbranch')) {
            Schema::create('msbranch', function (Blueprint $table) {
                $table->increments('rid');
                $table->string('kodecabang', 50)->unique();
                $table->string('namacabang', 255);
                $table->string('area', 150)->nullable();
                $table->string('kota', 150)->nullable();
                $table->string('provinsi', 150)->nullable();
                $table->string('alamat', 255)->nullable();
                $table->string('contactperson', 150)->nullable();
                $table->string('telepon', 150)->nullable();
                $table->string('email', 150)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
                $table->date('startdate');
                $table->date('enddate')->nullable();
            });
        }

        if (! Schema::hasTable('msemployee')) {
            Schema::create('msemployee', function (Blueprint $table) {
                $table->integer('rid')->nullable();
                $table->string('idk', 20)->primary();
                $table->string('nik', 16);
                $table->string('nama', 200);
                $table->string('jeniskelamin', 20);
                $table->string('alamat', 255);
                $table->string('tempatlahir', 100)->nullable();
                $table->date('tanggallahir')->nullable();
                $table->date('tanggalmasuk');
                $table->string('npwp', 20)->nullable();
                $table->string('namaberdasarnpwp', 200)->nullable();
                $table->string('alamatberdasarnpwp', 255)->nullable();
                $table->string('nokk', 50)->nullable();
                $table->string('status', 25)->nullable();
                $table->smallInteger('jumlahanak')->nullable();
                $table->string('nohp', 150)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('agama', 50)->nullable();
                $table->string('goldarah', 3)->nullable();
                $table->string('pendidikan', 50)->nullable();
                $table->string('lulusandari', 200)->nullable();
                $table->string('tahunlulus', 16)->nullable();
                $table->string('bpjstk', 25)->nullable();
                $table->string('nobpjstk', 50)->nullable();
                $table->boolean('bpjskesehatan')->default(false);
                $table->string('nobpjskesehatan', 50)->nullable();
                $table->string('kodeposisi', 100)->nullable();
                $table->string('statusbekerja', 50);
                $table->date('tanggalberhentibekerja')->nullable();
                $table->date('tanggalterakhirbekerja')->nullable();
                $table->string('periodepenggajian', 30)->nullable();
                $table->string('kodecabang', 50)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->string('userid', 25);
            });
        }
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}
};
