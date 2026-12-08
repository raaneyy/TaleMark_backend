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
        Schema::create('statistik_user', function (Blueprint $table) {
            $table->increments('id_statistik_user');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('page_total')->default(0);
            $table->unsignedInteger('book_total')->default(0);
            $table->date('date');

            $table->unique(['id_user', 'date'], 'uq_statistik_user_date');

            $table->foreign('id_user', 'fk_statistik_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statistik_user');
    }
};
