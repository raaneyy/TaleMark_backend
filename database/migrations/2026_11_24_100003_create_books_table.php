<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menjamin tabel `buku`, `library`, dan `review` sesuai skema SQL terbaru tersedia.
     */
    public function up(): void
    {
        if (! Schema::hasTable('buku')) {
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
                $table->foreign('id_user', 'fk_buku_user')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_admin', 'fk_buku_admin')
                    ->references('id_admin')
                    ->on('admin')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        } elseif (! Schema::hasColumn('buku', 'cover')) {
            Schema::table('buku', function (Blueprint $table) {
                $table->string('cover')->nullable()->after('book_name');
            });
        }

        if (! Schema::hasTable('library')) {
            Schema::create('library', function (Blueprint $table) {
                $table->increments('id_library');
                $table->unsignedBigInteger('id_user');
                $table->unsignedInteger('id_buku');
                $table->enum('status_baca', ['belum', 'sedang dibaca', 'sudah'])->default('belum');
                $table->unsignedInteger('current_page')->default(0);
                $table->dateTime('finished_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('id_user', 'fk_library_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_buku', 'fk_library_buku')
                    ->references('id_buku')
                    ->on('buku')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->unique(['id_user', 'id_buku'], 'uq_library_user_buku');
            });
        }

        if (! Schema::hasTable('review')) {
            Schema::create('review', function (Blueprint $table) {
                $table->increments('id_review');
                $table->unsignedBigInteger('id_user');
                $table->unsignedInteger('id_buku');
                $table->unsignedTinyInteger('rating');
                $table->text('review')->nullable();
                $table->dateTime('created_at')->useCurrent();

                $table->foreign('id_user', 'fk_review_user')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('id_buku', 'fk_review_buku')
                    ->references('id_buku')
                    ->on('buku')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->unique(['id_user', 'id_buku'], 'uq_review_user_buku');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review');
        Schema::dropIfExists('library');
        Schema::dropIfExists('buku');
    }
};
