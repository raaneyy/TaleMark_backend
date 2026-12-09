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
        if (! Schema::hasTable('feed_posts')) {
            Schema::create('feed_posts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('book_id')->nullable();
                $table->string('activity_type', 40)->default('finished_book');
                $table->unsignedInteger('page_number')->nullable();
                $table->decimal('rating', 2, 1)->nullable();
                $table->text('caption')->nullable();
                $table->text('marginalia')->nullable();
                $table->string('visibility', 20)->default('public');
                $table->unsignedInteger('shares_count')->default(0);
                $table->timestamps();

                $table->foreign('book_id')->references('id_buku')->on('buku')->nullOnDelete();
                $table->index(['user_id', 'created_at']);
                $table->index('visibility');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feed_posts');
    }
};
