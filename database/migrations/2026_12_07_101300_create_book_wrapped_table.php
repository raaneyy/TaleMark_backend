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
        Schema::create('book_wrapped', function (Blueprint $table) {
            $table->increments('id_wrapped');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku')->nullable();
            $table->unsignedTinyInteger('periode_bulan');
            $table->unsignedSmallInteger('periode_tahun');
            $table->unsignedInteger('jumlah_buku')->default(0);
            $table->unsignedInteger('streak_baca')->default(0);
            $table->date('tampil_mulai');
            $table->date('tampil_selesai');

            $table->unique(['id_user', 'periode_tahun', 'periode_bulan'], 'uq_wrapped_user_periode');

            $table->foreign('id_buku', 'fk_wrapped_buku')->references('id_buku')->on('buku')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_wrapped_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_wrapped');
    }
};
