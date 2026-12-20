<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom bio (opsional, maks 200 karakter) di tabel users
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 200)->nullable()->after('avatar');
        });

        // 2. Tambah penanda moderasi admin di tabel post (bawaan 0 = tampil normal)
        Schema::table('post', function (Blueprint $table) {
            $table->boolean('disembunyikan_admin')->default(false)->after('post_status');
        });

        // 3. Buat tabel relasi follow antar-pengguna
        Schema::create('user_follows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('follower_id');
            $table->unsignedBigInteger('following_id');
            $table->timestamp('created_at')->useCurrent();

            // Satu pasangan pengikut -> diikuti hanya boleh tercatat sekali
            $table->unique(['follower_id', 'following_id'], 'uq_user_follows_pair');
            $table->index('following_id', 'idx_user_follows_following_id');

            $table->foreign('follower_id', 'fk_user_follows_follower')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('following_id', 'fk_user_follows_following')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_follows');

        Schema::table('post', function (Blueprint $table) {
            $table->dropColumn('disembunyikan_admin');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('bio');
        });
    }
};
