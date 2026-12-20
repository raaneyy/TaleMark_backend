<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post', function (Blueprint $table) {
            $table->unsignedInteger('id_buku')->nullable()->after('library_book_id');
            $table->string('book_source', 30)->nullable()->after('id_buku');
            $table->string('book_genre', 100)->nullable()->after('book_page');
            $table->unsignedInteger('book_total_pages')->nullable()->after('book_genre');
            $table->string('book_isbn', 32)->nullable()->after('book_total_pages');

            $table->index('id_buku', 'idx_post_id_buku');

            $table->foreign('id_buku', 'fk_post_buku')
                ->references('id_buku')
                ->on('buku')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('post', function (Blueprint $table) {
            $table->dropForeign('fk_post_buku');
            $table->dropIndex('idx_post_id_buku');
            $table->dropColumn([
                'id_buku',
                'book_source',
                'book_genre',
                'book_total_pages',
                'book_isbn',
            ]);
        });
    }
};
