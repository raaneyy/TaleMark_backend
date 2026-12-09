<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan primary key dan auto_increment aktif pada tabel `library` dan `review`.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasTable('library')) {
            $pk = DB::select("SHOW KEYS FROM `library` WHERE Key_name = 'PRIMARY'");
            if ($pk === []) {
                DB::statement('ALTER TABLE `library` ADD PRIMARY KEY (`id_library`), MODIFY `id_library` INT UNSIGNED NOT NULL AUTO_INCREMENT');
            }
        }

        if (Schema::hasTable('review')) {
            $pk = DB::select("SHOW KEYS FROM `review` WHERE Key_name = 'PRIMARY'");
            if ($pk === []) {
                DB::statement('ALTER TABLE `review` ADD PRIMARY KEY (`id_review`), MODIFY `id_review` INT UNSIGNED NOT NULL AUTO_INCREMENT');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
