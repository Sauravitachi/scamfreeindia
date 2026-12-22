<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent Velantrio Ventures (velantrio.com) IT, AI & Offshore Operations CRM seeder.
 * Run standalone:
 *   php artisan db:seed --class=VelantrioSeeder
 *
 * Non-destructive: inserts/updates only Velantrio service categories, lead channels,
 * and chatbot branding settings without overwriting existing API keys or client records.
 */
class VelantrioSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $serviceCategories = [
            ['slug' => 'ai_automation', 'title' => 'AI Solutions & Automation', 'is_default' => 1],
            ['slug' => 'ai_chatbot_llm', 'title' => 'AI Chatbots & LLM Integration', 'is_default' => 0],
            ['slug' => 'document_intelligence', 'title' => 'Document Intelligence', 'is_default' => 0],
            ['slug' => 'web_crm_development', 'title' => 'Web & CRM Development', 'is_default' => 0],
            ['slug' => 'it_consulting_cloud', 'title' => 'IT Consulting & Cloud', 'is_default' => 0],
            ['slug' => 'dedicated_offshore_team', 'title' => 'Dedicated Offshore Teams', 'is_default' => 0],
            ['slug' => 'bpo_kpo_operations', 'title' => 'BPO & KPO Operations', 'is_default' => 0],
            ['slug' => 'data_validation', 'title' => 'Data Management & Validation', 'is_default' => 0],
        ];

        foreach ($serviceCategories as $category) {
            DB::table('scam_types')->updateOrInsert(
                ['slug' => $category['slug']],
                array_merge($category, ['updated_at' => $now, 'created_at' => $now])
            );
        }

        $leadChannels = [
            ['slug' => 'velantrio_web', 'title' => 'velantrio.com Website', 'indicator_color' => '#4f46e5'],
            ['slug' => 'velantrio_ai_bot', 'title' => 'Velantrio AI Chatbot', 'indicator_color' => '#06b6d4'],
            ['slug' => 'linkedin', 'title' => 'LinkedIn Outreach', 'indicator_color' => '#0a66c2'],
            ['slug' => 'referral', 'title' => 'Client Referral', 'indicator_color' => '#10b981'],
            ['slug' => 'whatsapp', 'title' => 'WhatsApp Business', 'indicator_color' => '#25d366'],
            ['slug' => 'email_inbound', 'title' => 'info@velantrio.com', 'indicator_color' => '#f59e0b'],
        ];

        foreach ($leadChannels as $channel) {
            if (! DB::table('scam_sources')->where('slug', $channel['slug'])->exists()) {
                DB::table('scam_sources')->insert([
                    'slug' => $channel['slug'],
                    'title' => $channel['title'],
                    'indicator_color' => $channel['indicator_color'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $chatbotSettings = [
            'chatbot_enabled' => '1',
            'chatbot_model' => 'gemini-2.0-flash',
            'chatbot_temperature' => '0.3',
            'chatbot_default_action_link' => 'https://velantrio.com/contact',
            'chatbot_default_action_label_en' => 'Book Discovery Call',
            'chatbot_default_action_label_hi' => 'डिस्कवरी कॉल बुक करें',
            'chatbot_system_prompt' => implode("\n", [
                'You are the official IT & AI Solutions Assistant for Velantrio Ventures (velantrio.com) — "Your Extended Team, Your Growth Partner", headquartered in SAS Nagar (Mohali), Punjab, India.',
                '',
                'Primary Objectives:',
                '1. Assist visitors exploring AI Solutions & Workflow Automation, AI Chatbots & LLM Integration, Document Intelligence, Web & CRM Development, IT Consulting & Cloud Audits, Dedicated Offshore Teams, BPO/KPO Operations, and Data Management & Validation.',
                '2. Emphasize Velantrio delivery quality: <2-hour response SLA, 5–14 day offshore team onboarding, human-in-the-loop QA, and RBAC security.',
                '3. Do not invent fixed pricing; politely collect the visitor Name, Email or Phone/WhatsApp number, and project scope to schedule a discovery call via velantrio.com or info@velantrio.com.',
            ]),
        ];

        foreach ($chatbotSettings as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'tag' => 'chatbot', 'updated_at' => $now]
            );
        }
    }
}
