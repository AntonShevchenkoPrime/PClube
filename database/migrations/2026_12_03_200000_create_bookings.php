<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained('games__libraries')->nullOnDelete();
            $table->string('game_name')->nullable();
            $table->string('client_name');
            $table->string('phone', 32)->nullable();
            $table->string('platform', 12);
            $table->string('hall');
            $table->unsignedSmallInteger('seat');
            $table->dateTime('starts_at')->index();
            $table->unsignedSmallInteger('duration');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('paid_amount')->default(0);
            $table->dateTime('paid_at')->nullable()->index();
            $table->string('status', 16)->index();
            $table->timestamps();
        });

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 12);
            $table->unsignedSmallInteger('seat');
            $table->dateTime('starts_at');
            $table->unique(['platform', 'starts_at', 'seat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('bookings');
    }
};
