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
        Schema::create('kutipan', function (Blueprint $table) {
            $table->increments('id_kutipan');
            $table->unsignedBigInteger('id_user');
            $table->unsignedInteger('id_buku');
            $table->text('isi_kutipan');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('id_buku', 'fk_kutipan_buku')->references('id_buku')->on('buku')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user', 'fk_kutipan_user')->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kutipan');
    }
};
