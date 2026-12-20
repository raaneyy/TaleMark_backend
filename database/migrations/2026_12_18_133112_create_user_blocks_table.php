<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('blocker_id');
            $table->unsignedBigInteger('blocked_id');
            $table->timestamp('created_at')->useCurrent();

            // Satu pasangan pemblokir -> terblokir hanya boleh tercatat sekali
            $table->unique(['blocker_id', 'blocked_id'], 'uq_user_blocks_pair');
            // Indeks bantu untuk mempercepat pengecekan blokir dua arah
            $table->index('blocked_id', 'idx_user_blocks_blocked_id');

            $table->foreign('blocker_id', 'fk_user_blocks_blocker')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('blocked_id', 'fk_user_blocks_blocked')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_blocks');
    }
};
