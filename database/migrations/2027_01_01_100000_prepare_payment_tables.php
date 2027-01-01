<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabel dipakai bersama aplikasi desktop; tabel dan kolom ditambahkan hanya kalau belum ada. */
    public function up(): void
    {
        $this->create('trpayment', function (Blueprint $table) {
            $table->increments('rid');
            $table->string('nopembayaran', 25);
            $table->date('tglpembayaran');
            $table->string('registryidbank', 100);
            $table->decimal('nominalpembayaran', 20, 2);
        });

        $this->create('trpaymentdetail', function (Blueprint $table) {
            $table->bigIncrements('rid');
            $table->string('nopembayaran', 25);
            $table->string('nofaktur', 100);
            $table->decimal('nominalfaktur', 20, 2);
            $table->date('tglpelunasanfaktur');
        });

        if (! Schema::hasColumn('trpayment', 'cancel')) {
            Schema::table('trpayment', function (Blueprint $table) {
                $table->boolean('cancel')->default(false);
                $table->date('tglcancel')->nullable();
                $table->string('keterangancancel', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('trhutang', 'sisafaktur')) {
            Schema::table('trhutang', function (Blueprint $table) {
                $table->decimal('sisafaktur', 20, 2)->nullable();
            });
        }

        DB::table('trhutang')->whereNull('sisafaktur')->update(['sisafaktur' => DB::raw('nominalfaktur - coalesce(nominalbayar, 0)')]);
    }

    public function down(): void {}

    private function create(string $name, Closure $columns): void
    {
        if (Schema::hasTable($name)) {
            return;
        }

        Schema::create($name, function (Blueprint $table) use ($columns) {
            $columns($table);
            $table->timestamp('created_at', 6)->useCurrent();
            $table->timestamp('updated_at', 6)->nullable();
            $table->string('userid', 25);
        });
    }
};
