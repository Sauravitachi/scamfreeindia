<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            DB::statement("ALTER TABLE chat_sessions MODIFY COLUMN category VARCHAR(60) NOT NULL DEFAULT 'other'");
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            DB::statement("ALTER TABLE chat_sessions MODIFY COLUMN category ENUM('cyber_crime', 'sebi_fraud', 'legal_consultation', 'general') NOT NULL DEFAULT 'general'");
        });
    }
};
