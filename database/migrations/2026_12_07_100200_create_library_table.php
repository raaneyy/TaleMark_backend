<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel `library` (skema SQL Talemark), terpisah dari `library_books`.
     */
    public function up(): void
    {
        Schema::create('library', function (Blueprint $table) {
            $table->increments('id_library');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku');
            $table->enum('status_baca', ['belum', 'sedang dibaca', 'sudah'])->default('belum');
            $table->unsignedInteger('current_page')->default(0);
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['id_user', 'id_buku'], 'uq_library_user_buku');

            $table->foreign('id_buku', 'fk_library_buku')->references('id_buku')->on('buku')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_library_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('library');
    }
};
