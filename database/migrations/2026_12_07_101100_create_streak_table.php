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
        Schema::create('streak', function (Blueprint $table) {
            $table->increments('id_streak');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('longest_streak')->default(0);
            $table->unsignedInteger('current_streak')->default(0);
            $table->date('last_read_date')->nullable();
            $table->dateTime('update_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique('id_user', 'uq_streak_user');

            $table->foreign('id_user', 'fk_streak_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('streak');
    }
};
