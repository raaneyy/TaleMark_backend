<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post', function (Blueprint $table) {
            $table->unsignedBigInteger('library_book_id')->nullable()->after('id_kutipan');
            $table->string('book_title', 255)->nullable()->after('library_book_id');
            $table->string('book_author', 255)->nullable()->after('book_title');
            $table->text('book_cover_url')->nullable()->after('book_author');
            $table->string('book_year', 10)->nullable()->after('book_cover_url');
            $table->string('book_page', 30)->nullable()->after('book_year');

            $table->index('library_book_id', 'idx_post_library_book_id');

            $table->foreign('library_book_id', 'fk_post_library_book')
                ->references('id')
                ->on('library_books')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('post', function (Blueprint $table) {
            $table->dropForeign('fk_post_library_book');
            $table->dropIndex('idx_post_library_book_id');
            $table->dropColumn([
                'library_book_id',
                'book_title',
                'book_author',
                'book_cover_url',
                'book_year',
                'book_page',
            ]);
        });
    }
};
