<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_leads', function (Blueprint $table) {
            $table->string('platform', 40)->default('velantrio')->index()->after('id');
        });

        // Tag existing ScamFree-related leads accurately
        DB::table('chatbot_leads')
            ->where(function ($query) {
                $query->where('service_interest', 'like', '%cyber%')
                    ->orWhere('service_interest', 'like', '%sebi%')
                    ->orWhere('service_interest', 'like', '%stock broker%')
                    ->orWhere('service_interest', 'like', '%advisory%')
                    ->orWhere('service_interest', 'like', '%listed company%')
                    ->orWhere('service_interest', 'like', '%existing complaint%')
                    ->orWhere('source_page', 'like', '%scamfree%');
            })
            ->update(['platform' => 'scamfree']);
    }

    public function down(): void
    {
        Schema::table('chatbot_leads', function (Blueprint $table) {
            $table->dropIndex(['platform']);
            $table->dropColumn('platform');
        });
    }
};
