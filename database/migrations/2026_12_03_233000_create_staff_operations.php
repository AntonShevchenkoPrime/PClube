<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_channel', 48)->nullable();
            $table->string('payment_bank', 80)->nullable();
        });

        Schema::create('staff_invites', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('role', 16);
            $table->uuid('session_key');
            $table->timestamps();
        });

        Schema::create('club_shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('open_key')->nullable()->unique();
            $table->string('opened_by');
            $table->string('closed_by')->nullable();
            $table->unsignedInteger('opening_amount');
            $table->unsignedInteger('closing_amount')->nullable();
            $table->dateTime('opened_at');
            $table->dateTime('closed_at')->nullable();
        });

        Schema::create('club_fund_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained('club_shifts');
            $table->string('actor');
            $table->unsignedInteger('amount');
            $table->string('note');
            $table->dateTime('created_at');
        });

        Schema::create('club_activity', function (Blueprint $table) {
            $table->id();
            $table->string('actor');
            $table->string('section', 32);
            $table->string('subject');
            $table->string('action');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_activity');
        Schema::dropIfExists('club_fund_entries');
        Schema::dropIfExists('club_shifts');
        Schema::dropIfExists('staff_invites');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_channel', 'payment_bank']);
        });
    }
};
