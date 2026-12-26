<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('kind', 10); // call, meeting
            $table->string('type', 10); // voice, video
            $table->string('status', 12)->index(); // scheduled, ringing, active, ended, missed, declined, cancelled
            $table->string('title')->nullable();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('call_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('calls')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('session', 40)->nullable(); // the browser tab that is in the call
            $table->dateTime('joined_at')->nullable();
            $table->dateTime('last_seen_at')->nullable();
            $table->dateTime('left_at')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['call_id', 'user_id']);
        });

        // Short-lived connection details passed between browsers, deleted once received
        Schema::create('call_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('calls')->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('from_session', 40);
            $table->string('to_session', 40);
            $table->string('type', 10);
            $table->mediumText('data');
            $table->timestamp('created_at')->nullable();
            $table->index(['call_id', 'to_user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_signals');
        Schema::dropIfExists('call_participants');
        Schema::dropIfExists('calls');
    }
};
