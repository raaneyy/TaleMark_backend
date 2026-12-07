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
        Schema::create('post', function (Blueprint $table) {
            $table->increments('id_post');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_kutipan')->nullable();
            $table->enum('post_status', ['privat', 'public'])->default('public');
            $table->text('caption')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('update_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['post_status', 'created_at'], 'idx_post_timeline');

            $table->foreign('id_kutipan', 'fk_post_kutipan')->references('id_kutipan')->on('kutipan')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_post_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post');
    }
};
