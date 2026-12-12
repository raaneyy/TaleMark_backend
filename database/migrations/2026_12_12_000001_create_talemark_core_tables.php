<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menjamin seluruh tabel inti dari skema SQL `talemark` tersedia.
     */
    public function up(): void
    {
        if (! Schema::hasTable('book_wrapped')) {
            Schema::create('book_wrapped', function (Blueprint $table): void {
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
                $table->foreign('id_user', 'fk_wrapped_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_buku', 'fk_wrapped_buku')
                    ->references('id_buku')
                    ->on('buku')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('buku_favorit')) {
            Schema::create('buku_favorit', function (Blueprint $table): void {
                $table->increments('id_favorit');
                $table->unsignedBigInteger('id_user');
                $table->unsignedInteger('id_buku');
                $table->dateTime('created_at')->useCurrent();

                $table->unique(['id_user', 'id_buku'], 'uq_favorit_user_buku');
                $table->foreign('id_user', 'fk_favorit_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_buku', 'fk_favorit_buku')
                    ->references('id_buku')
                    ->on('buku')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('laporan')) {
            Schema::create('laporan', function (Blueprint $table): void {
                $table->increments('id_laporan');
                $table->unsignedBigInteger('id_user');
                $table->unsignedBigInteger('id_post')->nullable();
                $table->unsignedBigInteger('id_komentar')->nullable();
                $table->unsignedInteger('id_review')->nullable();
                $table->unsignedInteger('id_admin')->nullable();
                $table->text('alasan');
                $table->enum('status_laporan', ['baru', 'diproses', 'selesai', 'ditolak'])->default('baru');
                $table->dateTime('created_at')->useCurrent();

                $table->foreign('id_user', 'fk_laporan_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_post', 'fk_laporan_post')
                    ->references('id')
                    ->on('feed_posts')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_komentar', 'fk_laporan_komentar')
                    ->references('id')
                    ->on('post_comments')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_review', 'fk_laporan_review')
                    ->references('id_review')
                    ->on('review')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_admin', 'fk_laporan_admin')
                    ->references('id_admin')
                    ->on('admin')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('notifikasi')) {
            Schema::create('notifikasi', function (Blueprint $table): void {
                $table->increments('id_notifikasi');
                $table->unsignedInteger('id_admin');
                $table->string('judul', 150);
                $table->text('isi');
                $table->dateTime('waktu_kirim')->useCurrent();

                $table->foreign('id_admin', 'fk_notifikasi_admin')
                    ->references('id_admin')
                    ->on('admin')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('statistik_user')) {
            Schema::create('statistik_user', function (Blueprint $table): void {
                $table->increments('id_statistik_user');
                $table->unsignedBigInteger('id_user');
                $table->unsignedInteger('page_total')->default(0);
                $table->unsignedInteger('book_total')->default(0);
                $table->date('date');

                $table->unique(['id_user', 'date'], 'uq_statistik_user_date');
                $table->foreign('id_user', 'fk_statistik_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('streak')) {
            Schema::create('streak', function (Blueprint $table): void {
                $table->increments('id_streak');
                $table->unsignedBigInteger('id_user');
                $table->unsignedInteger('longest_streak')->default(0);
                $table->unsignedInteger('current_streak')->default(0);
                $table->date('last_read_date')->nullable();
                $table->dateTime('update_at')->useCurrent()->useCurrentOnUpdate();

                $table->unique(['id_user'], 'uq_streak_user');
                $table->foreign('id_user', 'fk_streak_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('streak');
        Schema::dropIfExists('statistik_user');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('laporan');
        Schema::dropIfExists('buku_favorit');
        Schema::dropIfExists('book_wrapped');
    }
};
