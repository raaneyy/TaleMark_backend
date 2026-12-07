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
        if (! Schema::hasColumn('users', 'status_akun')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('status_akun', ['aktif', 'nonaktif', 'diblokir'])->default('aktif')->after('password');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'status_akun')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('status_akun');
            });
        }
    }
};
