<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_saves', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_post');
            $table->unsignedBigInteger('id_user');
            $table->timestamp('created_at')->useCurrent();

            // Satu pengguna hanya dapat menyimpan satu postingan sekali
            $table->unique(['id_post', 'id_user'], 'uq_post_saves');
            $table->index(['id_user', 'created_at'], 'idx_post_saves_user_created');

            $table->foreign('id_post', 'fk_post_saves_post')
                ->references('id_post')
                ->on('post')
                ->onDelete('cascade');

            $table->foreign('id_user', 'fk_post_saves_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_saves');
    }
};
