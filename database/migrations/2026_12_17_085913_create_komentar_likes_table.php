<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komentar_likes', function (Blueprint $table) {
            $table->id();
            // Harus unsignedInteger agar cocok dengan komentar.id_komentar
            $table->unsignedInteger('id_komentar');
            // Harus unsignedBigInteger agar cocok dengan users.id
            $table->unsignedBigInteger('id_user');
            // -1 artinya menyukai komentar utama; 0, 1, 2... artinya menyukai balasan urutan ke-n
            $table->integer('reply_index')->default(-1);
            $table->timestamp('created_at')->useCurrent();

            // Satu user hanya boleh memberi 1 hati pada komentar/balasan yang sama
            $table->unique(['id_komentar', 'id_user', 'reply_index'], 'uq_komentar_likes_user');

            $table->foreign('id_komentar')
                ->references('id_komentar')
                ->on('komentar')
                ->onDelete('cascade');

            $table->foreign('id_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komentar_likes');
    }
};
