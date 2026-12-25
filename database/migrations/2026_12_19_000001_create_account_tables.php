<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'bio')) {
            Schema::table('users', function (Blueprint $t) {
                $t->text('bio')->nullable()->after('username');
            });
        }

        if (!Schema::hasTable('follows')) {
            Schema::create('follows', function (Blueprint $t) {
                $t->id();
                $t->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('following_id')->constrained('users')->cascadeOnDelete();
                $t->timestamps();
                $t->unique(['follower_id', 'following_id']);
            });
        }

        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('title');
                $t->text('body')->nullable();
                $t->timestamp('read_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('follows');
        if (Schema::hasColumn('users', 'bio')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('bio'));
        }
    }
};