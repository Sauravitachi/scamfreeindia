<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    public function generateResponse(string $userMessage, string $language = 'en', ?string $category = null): array
    {
        $settings = Setting::where('tag', 'chatbot')->get(['key', 'value'])->keyBy('key');

        $enabled = $settings->get('chatbot_enabled')?->value !== '0';
        $defaultActionLink = $settings->get('chatbot_default_action_link')?->value ?: 'https://velantrio.com/contact';
        $actionLabelEn = $settings->get('chatbot_default_action_label_en')?->value ?: 'Book Discovery Call';
        $actionLabelHi = $settings->get('chatbot_default_action_label_hi')?->value ?: 'डिस्कवरी कॉल बुक करें';
        $defaultActionLabel = $language === 'hi' ? $actionLabelHi : $actionLabelEn;

        if (!$enabled) {
            return $this->getFallbackResponse($userMessage, $language, $category, $defaultActionLink, $defaultActionLabel);
        }

        $apiKey = $settings->get('chatbot_gemini_api_key')?->value
            ?: config('services.gemini.key')
            ?: config('services.gemini.api_key')
            ?: env('GEMINI_API_KEY');

        $model = $settings->get('chatbot_model')?->value ?: 'gemini-2.0-flash';
        $temperature = (float) ($settings->get('chatbot_temperature')?->value ?? 0.3);

        $customPrompt = $settings->get('chatbot_system_prompt')?->value;
        $basePrompt = $customPrompt ?: <<<EOT
You are the official IT & AI Solutions Assistant for Velantrio Ventures (velantrio.com) — "Your Extended Team, Your Growth Partner", headquartered in Mohali (Punjab), India.

Core Services:
1. AI Solutions & Workflow Automation ("ai_solutions"): Custom AI chatbots, document intelligence, LLM integrations with CRMs/APIs, and human-in-the-loop automation.
2. Web & CRM Development ("web_crm"): Full-stack agile engineering, custom SaaS apps, internal portals, and tailored CRM/ERP ecosystems.
3. IT Consulting & Cloud ("it_consulting"): Enterprise architecture, API integrations, cloud optimization, and security audits.
4. Dedicated Offshore Teams ("offshore_teams"): Full-time remote engineering, analyst, and operations pods (5–14 day onboarding).
5. BPO / KPO & Data Management ("bpo_data"): 24/7 voice/chat support, tele-data validation, CRM hygiene, KYC/AML verification, and financial research.

Guidelines:
- Keep answers concise, warm, consultative, and enterprise-ready.
- Never invent fixed pricing or unverified guarantees; offer to schedule a discovery call via velantrio.com or info@velantrio.com for a tailored proposal.
- Politely ask for their Name, Email or Phone/WhatsApp number, and project/team requirements when they show interest.
- Identify any phone numbers or estimated project budgets mentioned.
EOT;

        $categoryContext = $category ? "Current Service Category: {$category}\n" : '';

        $fullPrompt = <<<EOT
{$basePrompt}
{$categoryContext}
Language: Respond in {$language} (if 'hi', respond in clear Hindi / Hinglish. If 'en', respond in clear professional English).

You MUST respond strictly with a valid JSON object matching this schema:
{
"category": "ai_solutions" | "web_crm" | "it_consulting" | "offshore_teams" | "bpo_data" | "other",
"reply": "Your response text here",
"action_link": "{$defaultActionLink}",
"action_label": "{$defaultActionLabel}",
"requires_urgent_lawyer": false,
"detected_loss": null | number
}
EOT;

        try {
            if ($apiKey) {
                $response = Http::timeout(15)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'contents' => [['role' => 'user', 'parts' => [['text' => $fullPrompt . "\n\nUser Question: " . $userMessage]]]],
                        'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => $temperature],
                    ]
                );

                if ($response->successful()) {
                    $rawText = $response->json('candidates.0.content.parts.0.text');
                    $parsed = json_decode($rawText, true);
                    if (is_array($parsed) && isset($parsed['reply'])) {
                        return $parsed;
                    }
                } else {
                    Log::warning('Gemini API request failed with status: ' . $response->status() . ' body: ' . $response->body());
                }
            } else {
                Log::info('Chatbot Gemini API key is missing. Using Velantrio intelligent fallback.');
            }
        } catch (\Throwable $e) {
            Log::error('Chatbot AI Error: ' . $e->getMessage());
        }

        return $this->getFallbackResponse($userMessage, $language, $category, $defaultActionLink, $defaultActionLabel);
    }

    protected function getFallbackResponse(string $userMessage, string $language, ?string $category, string $actionLink, string $actionLabel): array
    {
        $text = strtolower($userMessage);
        $hasPhone = preg_match('/\b[6-9]\d{9}\b/', $userMessage, $phoneMatches);
        $phone = $hasPhone ? $phoneMatches[0] : null;

        $detectedBudget = null;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:lakh|lac|lacs)/i', $text, $m)) {
            $detectedBudget = (float) $m[1] * 100000;
        } elseif (preg_match('/(\d+)\s*k\b/i', $text, $m)) {
            $detectedBudget = (float) $m[1] * 1000;
        } elseif (preg_match('/(?:rs\.?|inr|₹|\$)\s*([\d,]+)/i', $text, $m)) {
            $detectedBudget = (float) str_replace(',', '', $m[1]);
        }

        if ($phone) {
            $reply = $language === 'hi'
                ? "धन्यवाद! आपका संपर्क नंबर ({$phone}) हमारी Velantrio Ventures टीम के साथ दर्ज कर लिया गया है। हमारे समाधान सलाहकार 2 घंटे के भीतर आपसे संपर्क करेंगे।"
                : "Thank you! Your phone number ({$phone}) has been registered with our Velantrio Ventures solutions desk. A specialist will review your requirements and connect with you within our 2-hour SLA.";
            return [
                'category' => $category ?? 'other',
                'reply' => $reply,
                'action_link' => $actionLink,
                'action_label' => $language === 'hi' ? 'कॉल की पुष्टि करें' : 'Confirm Discovery Call',
                'requires_urgent_lawyer' => false,
                'detected_loss' => $detectedBudget,
            ];
        }

        switch ($category) {
            case 'ai_solutions':
                $reply = $language === 'hi'
                    ? "Velantrio कस्टम AI चैटबॉट, डॉक्यूमेंट इंटेलिजेंस, LLM इंटीग्रेशन और वर्कफ़्लो ऑटोमेशन तैयार करता है। कृपया अपनी उपयोग स्थिति और संपर्क विवरण साझा करें।"
                    : "Velantrio builds production AI chatbots, document intelligence pipelines, CRM LLM integrations, and workflow automation with human-in-the-loop QA. Could you share your target use case and contact details?";
                $actionLabel = $language === 'hi' ? 'AI कंसल्टेशन बुक करें' : 'Book AI Consultation';
                break;
            case 'web_crm':
                $reply = $language === 'hi'
                    ? "हमारी फुल-स्टैक इंजीनियरिंग टीम कस्टम वेब ऐप्स, SaaS प्लेटफॉर्म और टेलर्ड CRM/ERP सिस्टम बनाती है। कृपया अपनी प्रोजेक्ट आवश्यकता और टाइमलाइन बताएं।"
                    : "Our agile engineering team designs and ships custom web apps, SaaS platforms, internal portals, and tailored CRM/ERP ecosystems. Share a brief overview of your scope and timeline for a custom proposal.";
                $actionLabel = $language === 'hi' ? 'प्रोजेक्ट स्कोप डिस्कस करें' : 'Discuss Project Scope';
                break;
            case 'it_consulting':
                $reply = $language === 'hi'
                    ? "Velantrio एंटरप्राइज़ आर्किटेक्चर, API इंटीग्रेशन, क्लाउड ऑप्टिमाइज़ेशन और सिक्योरिटी ऑडिट प्रदान करता है।"
                    : "Velantrio provides enterprise architecture advisory, custom API integration, cloud modernization, and security compliance audits. What technical goal can our leads help you solve?";
                $actionLabel = $language === 'hi' ? 'IT आर्किटेक्ट से बात करें' : 'Speak With an Architect';
                break;
            case 'offshore_teams':
                $reply = $language === 'hi'
                    ? "हम 5–14 दिनों में समर्पित ऑफ़शोर इंजीनियरिंग और ऑपरेशंस टीमें (Mohali Hub) ऑनबोर्ड करते हैं।"
                    : "We deploy dedicated, full-time offshore pods from our Mohali delivery hub in 5–14 days. Which roles and team size are you looking to hire?";
                $actionLabel = $language === 'hi' ? 'टीम प्लान बनाएं' : 'Build Your Offshore Pod';
                break;
            case 'bpo_data':
                $reply = $language === 'hi'
                    ? "हम 24/7 BPO/KPO सपोर्ट, टेली-डेटा वैलिडेशन, CRM हाइजीन, KYC/AML और बैक-ऑफ़िस सेवाएं SLA के साथ प्रदान करते हैं।"
                    : "We deliver 24/7 voice/chat support, tele-data validation, CRM enrichment, KYC/AML verification, and back-office KPO workflows backed by daily QA reports.";
                $actionLabel = $language === 'hi' ? 'SLA कोट प्राप्त करें' : 'Request SLA Quote';
                break;
            default:
                if (preg_match('/ai|bot|llm|gpt|gemini|automation|document/i', $text)) {
                    $category = 'ai_solutions';
                    $reply = 'Velantrio specializes in AI chatbots, document intelligence, LLM integrations, and workflow automation. Share your Name, Email/Phone, and automation goal to schedule a demo.';
                } elseif (preg_match('/crm|web|app|saas|laravel|react|software|portal/i', $text)) {
                    $category = 'web_crm';
                    $reply = 'Our full-stack engineering teams build custom web applications, portals, and CRM systems. Share your requirements and contact details so our technical lead can follow up.';
                } elseif (preg_match('/cloud|api|architect|security|audit|consulting/i', $text)) {
                    $category = 'it_consulting';
                    $reply = 'We offer enterprise IT consulting, cloud optimization, and custom API integrations. Share your contact info and current stack to book a discovery call.';
                } elseif (preg_match('/team|offshore|hire|staff|developer|pod|remote/i', $text)) {
                    $category = 'offshore_teams';
                    $reply = 'We can onboard a dedicated offshore team in 5–14 days from our Mohali delivery hub. Tell us which roles you need and how we can reach you.';
                } elseif (preg_match('/bpo|kpo|data|validation|support|kyc|aml|back.?office/i', $text)) {
                    $category = 'bpo_data';
                    $reply = 'Our BPO/KPO and data management teams provide 24/7 SLA-backed operations and multi-stage QA validation. Share your workflow volume and contact details to get started.';
                } else {
                    $category = 'other';
                    $reply = 'Welcome to Velantrio Ventures (velantrio.com)! We help global businesses scale with AI solutions, custom IT & CRM engineering, dedicated offshore teams, and BPO/KPO operations. How can we help you today?';
                }
                break;
        }

        return [
            'category' => $category ?? 'other',
            'reply' => $reply,
            'action_link' => $actionLink,
            'action_label' => $actionLabel,
            'requires_urgent_lawyer' => false,
            'detected_loss' => $detectedBudget,
        ];
    }
}
