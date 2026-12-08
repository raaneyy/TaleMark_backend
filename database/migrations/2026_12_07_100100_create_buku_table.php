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
        Schema::create('buku', function (Blueprint $table) {
            $table->increments('id_buku');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedInteger('id_admin')->nullable();
            $table->string('book_name');
            $table->string('cover')->nullable();
            $table->text('synopsis')->nullable();
            $table->date('release_date')->nullable();
            $table->string('author', 150)->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('genre', 100)->nullable();
            $table->string('isbn', 20)->nullable()->unique('uq_buku_isbn');
            $table->enum('status_validasi', ['menunggu', 'valid', 'ditolak'])->default('menunggu');

            $table->index(['genre', 'country', 'release_date'], 'idx_buku_filter');

            $table->foreign('id_admin', 'fk_buku_admin')->references('id_admin')->on('admin')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_buku_user')->references('id')->on('users')
                ->nullOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buku');
    }
};
