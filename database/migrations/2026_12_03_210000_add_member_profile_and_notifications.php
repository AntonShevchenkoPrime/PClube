<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable();
            $table->string('city', 100)->nullable();
            $table->foreignId('favorite_game_id')->nullable()->constrained('games__libraries')->nullOnDelete();
            $table->unsignedInteger('bonus_balance')->default(0);
        });

        Schema::create('member_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 24);
            $table->string('message');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_notifications');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('favorite_game_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'city', 'bonus_balance']);
        });
    }
};
