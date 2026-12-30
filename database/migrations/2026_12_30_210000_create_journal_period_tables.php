<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabel dipakai bersama aplikasi desktop; dibuat hanya kalau belum ada (tes dan instalasi kosong). */
    public function up(): void
    {
        $this->create('trjournal', function (Blueprint $table) {
            $table->bigIncrements('rid');
            $table->string('journalno', 255);
            $table->date('journaldate');
        });

        $this->create('trjournaldetail', function (Blueprint $table) {
            $table->bigIncrements('rid');
            $table->string('journalno', 255);
            $table->date('journaldate');
            $table->string('notransaksi', 50);
            $table->string('deskripsitransaksi', 255);
            $table->date('tgltransaksi');
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('kredit', 20, 2)->default(0);
            $table->string('trxsource', 255);
            $table->string('trxsourcetable', 255);
            $table->bigInteger('trxsourcetablerid');
        });

        $this->create('trperiodstatus', function (Blueprint $table) {
            $table->increments('rid');
            $table->string('trxsource', 255);
            $table->string('periodname', 25);
            $table->date('perioddatestart');
            $table->date('perioddateend');
            $table->string('periodstatus', 25);
            $table->unique(['trxsource', 'periodname']);
        });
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
