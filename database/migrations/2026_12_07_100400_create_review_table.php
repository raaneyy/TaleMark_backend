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
        Schema::create('review', function (Blueprint $table) {
            $table->increments('id_review');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku');
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['id_user', 'id_buku'], 'uq_review_user_buku');

            $table->foreign('id_buku', 'fk_review_buku')->references('id_buku')->on('buku')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_review_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review');
    }
};
