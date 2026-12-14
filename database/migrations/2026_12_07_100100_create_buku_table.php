<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('buku')) {
            return;
        }

        Schema::create('buku', function (Blueprint $table) {
            $table->increments('id_buku');
            $table->unsignedInteger('id_user')->nullable();
            $table->unsignedBigInteger('submitted_by_user_id')->nullable();
            $table->unsignedInteger('id_admin')->nullable();
            $table->string('book_name', 255);
            $table->string('publisher', 150)->nullable();
            $table->string('cover', 255)->nullable();
            $table->text('synopsis')->nullable();
            $table->date('release_date')->nullable();
            $table->string('author', 150)->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('genre', 100)->nullable();
            $table->string('format', 50)->nullable()->default('Paperback');
            $table->string('isbn', 20)->nullable()->unique('uq_buku_isbn');
            $table->enum('status_validasi', ['menunggu', 'valid', 'ditolak'])->default('menunggu');
            $table->timestamps();

            $table->index(['genre', 'country', 'release_date'], 'idx_buku_filter');

            $table->foreign('submitted_by_user_id', 'fk_buku_submitted_user')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // The buku table is owned by the earlier schema migration.
    }
};
