<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menghapus tabel duplikat (`komentar`, `post`, `kutipan`, `timer`)
     * dan mengarahkan relasi `laporan` ke `feed_posts` serta `post_comments`.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('laporan')) {
            $this->repointLaporanForeignKey('id_post', 'post', 'feed_posts', 'fk_laporan_post');
            $this->repointLaporanForeignKey('id_komentar', 'komentar', 'post_comments', 'fk_laporan_komentar');
        }

        Schema::dropIfExists('komentar');
        Schema::dropIfExists('post');
        Schema::dropIfExists('kutipan');
        Schema::dropIfExists('timer');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sengaja tidak membuat ulang tabel duplikat lama.
    }

    private function repointLaporanForeignKey(
        string $column,
        string $legacyTable,
        string $targetTable,
        string $constraintName,
    ): void {
        if (! Schema::hasColumn('laporan', $column) || ! Schema::hasTable($targetTable)) {
            return;
        }

        $fkInfo = DB::selectOne(
            'SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
             LIMIT 1',
            ['laporan', $column]
        );

        if ($fkInfo && $fkInfo->REFERENCED_TABLE_NAME === $targetTable) {
            return;
        }

        if ($fkInfo && $fkInfo->REFERENCED_TABLE_NAME === $legacyTable) {
            DB::statement("ALTER TABLE `laporan` DROP FOREIGN KEY `{$fkInfo->CONSTRAINT_NAME}`");
        }

        DB::table('laporan')->whereNotNull($column)->update([$column => null]);
        DB::statement("ALTER TABLE `laporan` MODIFY `{$column}` BIGINT UNSIGNED NULL");
        DB::statement(
            "ALTER TABLE `laporan` ADD CONSTRAINT `{$constraintName}` FOREIGN KEY (`{$column}`) REFERENCES `{$targetTable}` (`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        );
    }
};
