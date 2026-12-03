<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('user_books')) {
            Schema::create('user_books', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('book_id');
                $table->string('status', 50)->default('mau_dibaca');
                $table->integer('current_page')->default(0);
                $table->integer('total_pages')->default(0);
                $table->decimal('rating', 3, 1)->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('book_id', 'user_books_book_id_foreign')
                    ->references('id_buku')
                    ->on('buku')
                    ->cascadeOnDelete();
                $table->unique(['user_id', 'book_id'], 'uq_user_books_user_book');
            });

            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `user_books` MODIFY `book_id` INT UNSIGNED NOT NULL');

            $hasBookFk = ! empty(DB::select(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'user_books'
                   AND COLUMN_NAME = 'book_id'
                   AND REFERENCED_TABLE_NAME = 'buku'"
            ));

            if (! $hasBookFk) {
                Schema::table('user_books', function (Blueprint $table) {
                    $table->foreign('book_id', 'user_books_book_id_foreign')
                        ->references('id_buku')
                        ->on('buku')
                        ->cascadeOnDelete();
                });
            }

            $hasUnique = ! empty(DB::select(
                "SHOW INDEX FROM `user_books` WHERE Key_name = 'uq_user_books_user_book'"
            ));

            if (! $hasUnique) {
                Schema::table('user_books', function (Blueprint $table) {
                    $table->unique(['user_id', 'book_id'], 'uq_user_books_user_book');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('user_books')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            Schema::table('user_books', function (Blueprint $table) {
                $table->dropForeign('user_books_book_id_foreign');
                $table->dropUnique('uq_user_books_user_book');
            });
        }
    }
};
