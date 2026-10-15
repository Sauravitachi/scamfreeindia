<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();            
            $table->foreignId('scam_lead_id')->nullable()->constrained('scam_leads')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('phone')->nullable()->index();
            $table->enum('preferred_language', ['en', 'hi'])->default('en');
            $table->enum('category', ['cyber_crime', 'sebi_fraud', 'legal_consultation', 'general'])->default('general');
            $table->decimal('loss_amount', 12, 2)->nullable();
            $table->boolean('requires_urgent_lawyer')->default(false);
            $table->enum('status', ['new', 'contacted', 'converted', 'closed'])->default('new');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};