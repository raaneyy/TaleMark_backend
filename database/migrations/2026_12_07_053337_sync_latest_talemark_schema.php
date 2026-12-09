<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sinkronkan database MySQL lokal ke skema SQL terbaru tanpa menghapus data yang ada.
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'status_akun')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('status_akun', 20)->default('aktif')->after('password');
            });
        }

        if (Schema::hasTable('buku')) {
            if (DB::getDriverName() === 'mysql') {
                $primaryKey = DB::select("SHOW KEYS FROM `buku` WHERE Key_name = 'PRIMARY'");
                if ($primaryKey === []) {
                    DB::statement('ALTER TABLE `buku` ADD PRIMARY KEY (`id_buku`), MODIFY `id_buku` INT UNSIGNED NOT NULL AUTO_INCREMENT');
                }
            }

            if (! Schema::hasColumn('buku', 'cover')) {
                Schema::table('buku', function (Blueprint $table): void {
                    $table->string('cover')->nullable()->after('book_name');
                });
            }

            if (DB::getDriverName() === 'mysql') {
                $statusColumn = DB::selectOne("SHOW COLUMNS FROM `buku` LIKE 'status_validasi'");
                if ($statusColumn && str_contains((string) $statusColumn->Type, "'pending'")) {
                    DB::statement("ALTER TABLE `buku` MODIFY `status_validasi` VARCHAR(20) NOT NULL DEFAULT 'menunggu'");
                    DB::table('buku')->where('status_validasi', 'pending')->update(['status_validasi' => 'menunggu']);
                    DB::table('buku')->where('status_validasi', 'disetujui')->update(['status_validasi' => 'valid']);
                    DB::statement("ALTER TABLE `buku` MODIFY `status_validasi` ENUM('menunggu','valid','ditolak') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu'");
                }
            }
        }

        if (DB::getDriverName() === 'mysql' && Schema::hasTable('feed_posts') && Schema::hasTable('buku')) {
            $fkInfo = DB::selectOne(
                "SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'feed_posts'
                   AND COLUMN_NAME = 'book_id'
                   AND REFERENCED_TABLE_NAME IS NOT NULL
                 LIMIT 1"
            );

            if ($fkInfo && $fkInfo->REFERENCED_TABLE_NAME === 'books' && Schema::hasTable('books')) {
                $oldBooks = DB::table('books')->get();
                $idMap = [];

                foreach ($oldBooks as $oldBook) {
                    $target = DB::table('buku')
                        ->where('isbn', $oldBook->isbn)
                        ->orWhere('book_name', $oldBook->title)
                        ->first();

                    if ($target) {
                        if (! $target->cover && $oldBook->cover_url) {
                            DB::table('buku')
                                ->where('id_buku', $target->id_buku)
                                ->update(['cover' => $oldBook->cover_url]);
                        }
                        $idMap[$oldBook->id] = $target->id_buku;
                    } else {
                        $newBukuId = DB::table('buku')->insertGetId([
                            'book_name' => $oldBook->title,
                            'author' => $oldBook->author,
                            'cover' => $oldBook->cover_url,
                            'release_date' => $oldBook->year ? sprintf('%04d-01-01', (int) $oldBook->year) : null,
                            'page' => $oldBook->pages ?: null,
                            'isbn' => $oldBook->isbn,
                            'status_validasi' => 'valid',
                        ]);
                        $idMap[$oldBook->id] = $newBukuId;
                    }
                }

                DB::statement("ALTER TABLE `feed_posts` DROP FOREIGN KEY `{$fkInfo->CONSTRAINT_NAME}`");

                foreach ($idMap as $oldId => $newId) {
                    DB::table('feed_posts')->where('book_id', $oldId)->update(['book_id' => $newId]);
                }

                DB::statement('ALTER TABLE `feed_posts` MODIFY `book_id` INT UNSIGNED NULL');
                DB::statement('ALTER TABLE `feed_posts` ADD CONSTRAINT `feed_posts_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `buku` (`id_buku`) ON DELETE SET NULL');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sengaja tidak me-rollback skema sinkronisasi agar data tidak hilang.
    }
};
