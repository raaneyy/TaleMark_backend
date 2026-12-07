<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Dibuat sebelum migration 'tambah_kolom_profil_ke_tabel_admin' (kolom profil di sana otomatis dilewati karena sudah ada).
     */
    public function up(): void
    {
        Schema::create('admin', function (Blueprint $table) {
            $table->increments('id_admin');
            $table->string('username', 50)->unique('uq_admin_username');
            $table->string('password');
            $table->string('nama', 100)->nullable();
            $table->string('email', 150)->nullable()->unique('admin_email_unique');
            $table->string('foto')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin');
    }
};
