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
        Schema::create('komentar', function (Blueprint $table) {
            $table->increments('id_komentar');
            $table->unsignedInteger('id_post');
            $table->unsignedBigInteger('id_user');
            $table->text('comment');
            $table->text('reply')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('id_post', 'fk_komentar_post')->references('id_post')->on('post')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_komentar_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('komentar');
    }
};
