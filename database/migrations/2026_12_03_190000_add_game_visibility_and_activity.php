<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games__libraries', function (Blueprint $table) {
            $table->boolean('is_visible')->default(true);
        });

        Schema::create('game_activity', function (Blueprint $table) {
            $table->id();
            $table->string('actor');
            $table->string('game');
            $table->string('action');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_activity');
        Schema::table('games__libraries', function (Blueprint $table) {
            $table->dropColumn('is_visible');
        });
    }
};
