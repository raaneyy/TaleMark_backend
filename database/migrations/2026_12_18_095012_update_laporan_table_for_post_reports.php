<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            // dibuat nullable biar aman untuk data lama & halaman admin
            $table->text('cuplikan_post')->nullable()->after('alasan');
            $table->unsignedBigInteger('id_pemilik_post')->nullable()->after('cuplikan_post');

            //ngubah fk_laporan_post dari ON DELETE CASCADE jadi ON DELETE SET NULL
            $table->dropForeign('fk_laporan_post');
            $table->foreign('id_post', 'fk_laporan_post')
                ->references('id_post')
                ->on('post')
                ->onDelete('set null')
                ->onUpdate('cascade');

            //relasi ke pemilik postingan (buat SET NULL jika akun dihapus biar arsip laporan utuh)
            $table->foreign('id_pemilik_post', 'fk_laporan_pemilik_post')
                ->references('id')
                ->on('users')
                ->onDelete('set null')
                ->onUpdate('cascade');

            //secure keamanan, jadi 1 user hanya boleh melaporkan 1 postingan 1 kali
            $table->unique(['id_user', 'id_post'], 'uq_laporan_user_post');
        });
    }

    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->dropUnique('uq_laporan_user_post');
            $table->dropForeign('fk_laporan_pemilik_post');
            $table->dropForeign('fk_laporan_post');

            $table->foreign('id_post', 'fk_laporan_post')
                ->references('id_post')
                ->on('post')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->dropColumn(['cuplikan_post', 'id_pemilik_post']);
        });
    }
};
