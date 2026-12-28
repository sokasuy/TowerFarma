<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hanya untuk test dan instalasi kosong. Di database yang sudah ada, msrole milik aplikasi desktop.
     */
    public function up(): void
    {
        if (Schema::hasTable('msrole')) {
            return;
        }

        Schema::create('msrole', function (Blueprint $table) {
            $table->integer('rid')->nullable();
            $table->string('rolename', 100)->primary();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->string('superid', 100)->nullable();
        });
    }

    /**
     * Sengaja kosong: rollback tidak boleh menghapus data aplikasi desktop.
     */
    public function down(): void {}
};
