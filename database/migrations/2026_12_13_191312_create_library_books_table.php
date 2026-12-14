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
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('open_library_key', 100)->nullable();
            $table->string('isbn', 32)->nullable();
            $table->string('title');
            $table->string('author');
            $table->string('publisher')->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->unsignedInteger('total_pages')->default(0);
            $table->unsignedInteger('current_page')->default(0);
            $table->string('language', 80)->nullable();
            $table->json('genres')->nullable();
            $table->string('status', 32)->default('Sedang Dibaca');
            $table->decimal('rating', 3, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('cover_url')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('format', 50)->nullable();
            $table->unsignedInteger('readers')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->boolean('is_archive_pick')->default(false);
            $table->json('quotes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'open_library_key']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'is_favorite']);
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'rating']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('library_books');
    }
};
