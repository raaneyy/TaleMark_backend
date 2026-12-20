<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_user_likes', function (Blueprint $table) {
            $table->id();
            // Harus unsignedInteger agar cocok dengan post.id_post
            $table->unsignedInteger('id_post');
            // Harus unsignedBigInteger agar cocok dengan users.id
            $table->unsignedBigInteger('id_user');
            $table->timestamp('created_at')->useCurrent();

            // Satu user hanya boleh memberi 1 hati pada postingan yang sama
            $table->unique(['id_post', 'id_user'], 'uq_post_user_likes');

            $table->foreign('id_post')
                ->references('id_post')
                ->on('post')
                ->onDelete('cascade');

            $table->foreign('id_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_user_likes');
    }
};
