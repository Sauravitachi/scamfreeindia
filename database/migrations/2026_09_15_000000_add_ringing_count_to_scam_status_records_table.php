<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scam_status_records', function (Blueprint $table) {
            $table->unsignedTinyInteger('ringing_count')->nullable()->after('status_remark');
        });
    }

    public function down(): void
    {
        Schema::table('scam_status_records', function (Blueprint $table) {
            $table->dropColumn('ringing_count');
        });
    }
};