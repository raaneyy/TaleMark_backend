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
        if (! Schema::hasTable('buku')) {
            Schema::create('buku', function (Blueprint $table) {
                $table->increments('id_buku');
                $table->unsignedInteger('id_user')->nullable();
                $table->unsignedBigInteger('submitted_by_user_id')->nullable();
                $table->unsignedInteger('id_admin')->nullable();
                $table->text('synopsis')->nullable();
                $table->date('release_date')->nullable();
                $table->string('author', 150)->nullable();
                $table->unsignedInteger('page')->nullable();
                $table->string('book_name', 255);
                $table->string('publisher', 150)->nullable();
                $table->string('country', 100)->nullable();
                $table->string('genre', 100)->nullable();
                $table->string('format', 50)->nullable()->default('Paperback');
                $table->string('isbn', 20)->nullable()->unique();
                $table->string('cover', 255)->nullable();
                $table->enum('status_validasi', ['menunggu', 'valid', 'ditolak'])->default('menunggu');
                $table->timestamps();

                $table->foreign('submitted_by_user_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });

            return;
        }

        if (DB::getDriverName() === 'mysql') {
            $idColumn = DB::selectOne("SHOW COLUMNS FROM `buku` WHERE Field = 'id_buku'");
            $hasPrimary = ! empty(DB::select("SHOW INDEX FROM `buku` WHERE Key_name = 'PRIMARY'"));

            if ($idColumn && ! str_contains(strtolower((string) $idColumn->Extra), 'auto_increment')) {
                $definition = $hasPrimary
                    ? 'ALTER TABLE `buku` MODIFY `id_buku` INT UNSIGNED NOT NULL AUTO_INCREMENT'
                    : 'ALTER TABLE `buku` MODIFY `id_buku` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';

                DB::statement($definition);
            }
        }

        Schema::table('buku', function (Blueprint $table) {
            if (! Schema::hasColumn('buku', 'submitted_by_user_id')) {
                $table->unsignedBigInteger('submitted_by_user_id')->nullable()->after('id_user');
                $table->foreign('submitted_by_user_id', 'fk_buku_submitted_user')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('buku', 'publisher')) {
                $table->string('publisher', 150)->nullable()->after('book_name');
            }

            if (! Schema::hasColumn('buku', 'format')) {
                $table->string('format', 50)->nullable()->default('Paperback')->after('genre');
            }

            if (! Schema::hasColumn('buku', 'cover')) {
                $table->string('cover', 255)->nullable()->after('isbn');
            }

            if (! Schema::hasColumn('buku', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }

            if (! Schema::hasColumn('buku', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('buku')) {
            return;
        }

        Schema::table('buku', function (Blueprint $table) {
            if (Schema::hasColumn('buku', 'submitted_by_user_id')) {
                $table->dropForeign('fk_buku_submitted_user');
            }

            $columns = array_values(array_filter(
                ['submitted_by_user_id', 'publisher', 'format', 'cover', 'created_at', 'updated_at'],
                fn (string $column) => Schema::hasColumn('buku', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
