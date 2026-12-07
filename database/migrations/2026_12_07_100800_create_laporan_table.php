<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_post')->nullable();
            $table->unsignedInteger('id_komentar')->nullable();
            $table->unsignedInteger('id_review')->nullable();
            $table->unsignedInteger('id_admin')->nullable();
            $table->text('alasan');
            $table->enum('status_laporan', ['baru', 'diproses', 'selesai', 'ditolak'])->default('baru');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('id_admin', 'fk_laporan_admin')->references('id_admin')->on('admin')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('id_komentar', 'fk_laporan_komentar')->references('id_komentar')->on('komentar')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_post', 'fk_laporan_post')->references('id_post')->on('post')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_review', 'fk_laporan_review')->references('id_review')->on('review')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_laporan_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
