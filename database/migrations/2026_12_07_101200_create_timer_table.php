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
        Schema::create('timer', function (Blueprint $table) {
            $table->increments('id_timer');
            $table->unsignedBigInteger('id_user');
            $table->unsignedSmallInteger('durasi_menit');
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai')->nullable();

            $table->foreign('id_user', 'fk_timer_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timer');
    }
};
