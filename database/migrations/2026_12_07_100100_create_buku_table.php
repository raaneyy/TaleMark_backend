<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel buku sudah dibuat oleh migration sebelumnya.
        // Jangan membuat tabel yang sama dua kali.
        if (Schema::hasTable('buku')) {
            return;
        }

        Schema::create('buku', function (Blueprint $table) {
            $table->increments('id_buku');
            $table->unsignedInteger('id_user')->nullable();
            $table->unsignedBigInteger('submitted_by_user_id')->nullable();
            $table->unsignedInteger('id_admin')->nullable();
            $table->string('book_name');
            $table->string('cover')->nullable();
            $table->text('synopsis')->nullable();
            $table->date('release_date')->nullable();
            $table->string('author', 150)->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('genre', 100)->nullable();
            $table->string('isbn', 20)->nullable()->unique();
            $table->enum('status_validasi', ['menunggu', 'valid', 'ditolak'])->default('menunggu');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Tidak menghapus tabel buku karena sudah dikelola
        // oleh migration sebelumnya.
    }
};