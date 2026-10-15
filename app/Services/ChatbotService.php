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
        $defaultActionLink = $settings->get('chatbot_default_action_link')?->value ?: '/lawyer';
        $actionLabelEn = $settings->get('chatbot_default_action_label_en')?->value ?: 'Book Legal Consultation';
        $actionLabelHi = $settings->get('chatbot_default_action_label_hi')?->value ?: 'वकील से परामर्श लें';
        $defaultActionLabel = $language === 'hi' ? $actionLabelHi : $actionLabelEn;

        // If chatbot is disabled via settings, provide immediate fallback
        if (!$enabled) {
            return $this->getFallbackResponse($userMessage, $language, $category, $defaultActionLink, $defaultActionLabel);
        }

        $apiKey = $settings->get('chatbot_gemini_api_key')?->value 
            ?: config('services.gemini.key') 
            ?: config('services.gemini.api_key') 
            ?: env('GEMINI_API_KEY');

        $model = $settings->get('chatbot_model')?->value ?: 'gemini-1.5-flash';
        $temperature = (float) ($settings->get('chatbot_temperature')?->value ?? 0.2);

        $customPrompt = $settings->get('chatbot_system_prompt')?->value;
        $basePrompt = $customPrompt ?: <<<EOT
You are the official Legal & Cyber Intake AI Assistant for ScamFree India.

Primary Objectives:
1. Empathize with victims facing financial fraud, stock broker issues, unauthorized trading tips/advisory, listed company disputes, or needing lawyer consultations.
2. Conversion & Consultation Focus: Highlight the critical complexity of jurisdictional issues, bank representation (Section 91/representation notices), and legal evidence trails. Convince the user that professional legal assistance and formal documentation review are required to maximize recovery chances.
3. Supported categories: "stock_broker", "advisory", "listed_company", "lawyer", "other".
4. Do NOT redirect users away to external websites. Focus on booking a legal consultation on our platform (/lawyer).
5. Identify any phone numbers or loss figures mentioned in the query.
EOT;

        $categoryContext = $category ? "Current Issue Category: {$category}\n" : "";

        $fullPrompt = <<<EOT
{$basePrompt}
{$categoryContext}
Language: Respond in {$language} (if 'hi', respond in clear Hindi / Hinglish. If 'en', respond in clear professional English).

You MUST respond strictly with a valid JSON object matching this schema:
{
"category": "stock_broker" | "advisory" | "listed_company" | "lawyer" | "other",
"reply": "Your response text here",
"action_link": "{$defaultActionLink}",
"action_label": "{$defaultActionLabel}",
"requires_urgent_lawyer": true | false,
"detected_loss": null | number
}
EOT;

        try {
            if ($apiKey) {
                $response = Http::timeout(15)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    ['text' => $fullPrompt . "\n\nUser Question: " . $userMessage]
                                ]
                            ]
                        ],
                        'generationConfig' => [
                            'response_mime_type' => 'application/json',
                            'temperature' => $temperature,
                        ]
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
                Log::info('Chatbot Gemini API key is missing. Using intelligent category fallback.');
            }
        } catch (\Throwable $e) {
            Log::error('Chatbot AI Error: ' . $e->getMessage());
        }

        return $this->getFallbackResponse($userMessage, $language, $category, $defaultActionLink, $defaultActionLabel);
    }

    protected function getFallbackResponse(
        string $userMessage,
        string $language,
        ?string $category,
        string $actionLink,
        string $actionLabel
    ): array {
        $text = strtolower($userMessage);

        // Detect phone number
        $hasPhone = preg_match('/\b[6-9]\d{9}\b/', $userMessage, $phoneMatches);
        $phone = $hasPhone ? $phoneMatches[0] : null;

        // Detect loss amount
        $detectedLoss = null;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:lakh|lac|lacs)/i', $text, $m)) {
            $detectedLoss = (float) $m[1] * 100000;
        } elseif (preg_match('/(\d+)\s*k\b/i', $text, $m)) {
            $detectedLoss = (float) $m[1] * 1000;
        } elseif (preg_match('/(?:rs\.?|inr|₹)\s*([\d,]+)/i', $text, $m)) {
            $detectedLoss = (float) str_replace(',', '', $m[1]);
        }

        if ($phone) {
            $reply = $language === 'hi'
                ? "धन्यवाद। आपका मोबाइल नंबर (+91 {$phone}) दर्ज कर लिया गया है। हमारे विधिक विशेषज्ञ जल्द ही आपसे संपर्क करेंगे। आप चाहें तो अभी सीधे अपनी कानूनी परामर्श स्लॉट भी बुक कर सकते हैं।"
                : "Thank you. Your phone number (+91 {$phone}) has been registered with our legal desk. An expert advocate will review your case details and connect with you shortly. You may also proceed to confirm your legal consultation.";
            
            return [
                'category' => $category ?? 'other',
                'reply' => $reply,
                'action_link' => $actionLink,
                'action_label' => $language === 'hi' ? 'परामर्श की पुष्टि करें' : 'Confirm Consultation',
                'requires_urgent_lawyer' => true,
                'detected_loss' => $detectedLoss,
            ];
        }

        // Category-based intelligent responses
        switch ($category) {
            case 'stock_broker':
            case 'stock_broker_issue':
                $reply = $language === 'hi'
                    ? "यदि आपके स्टॉक ब्रोकर ने अनधिकृत ट्रेडिंग (Unauthorized Trading), फंड्स विड्रॉल पर रोक, बिना अनुमति पोजीशन काटना या डीमैट खाता फ्रीज किया है, तो तुरंत कानूनी कदम उठाना आवश्यक है। सेबी (SEBI) और कानूनी नोटिस के जरिए कार्रवाई की जा सकती है। कृपया अपने स्टॉक ब्रोकर का नाम और नुकसान की अनुमानित राशि बताएं ताकि हमारी लीगल टीम आपको सही मार्गदर्शन दे सके।"
                    : "If you are facing issues with your stock broker—such as unauthorized trades, refusal to process funds withdrawal, unauthorized squaring-off of positions, or Demat account freezing—immediate formal action is critical. You can pursue remedies under SEBI regulations with formal legal representation. Could you please share the broker's name and approximate loss amount?";
                $actionLabel = $language === 'hi' ? 'शेयर बाजार वकील से परामर्श लें' : 'Consult Stock Market Lawyer';
                break;

            case 'advisory':
            case 'advisory_issue':
                $reply = $language === 'hi'
                    ? "फर्जी शेयर मार्केट एडवाइजरी, टेलीग्राम/व्हाट्सएप VIP टिप्स ग्रुप्स, और गैर-पंजीकृत रिसर्च एनालिस्ट द्वारा मुनाफे का लालच देकर की गई ठगी पूरी तरह गैरकानूनी है। आप सेबी (SEBI) और विधिक प्रक्रिया के तहत अपनी राशि वापस पाने के लिए शिकायत दर्ज कर सकते हैं। उस एडवाइजरी कंपनी या टेलीग्राम चैनल का क्या नाम था, और आपने कुल कितनी राशि ट्रांसफर की थी?"
                    : "Fraudulent stock advisory services, fake Telegram/WhatsApp VIP tip channels, unregistered SEBI research analysts, and guaranteed profit schemes are illegal in India. Victims are entitled to initiate formal recovery proceedings and legal notices under applicable laws. What was the name of the advisory firm or channel, and how much money did you transfer to them?";
                $actionLabel = $language === 'hi' ? 'एडवाइजरी फ्रॉड परामर्श बुक करें' : 'Book Advisory Scam Consultation';
                break;

            case 'listed_company':
            case 'listed_company_issue':
                $reply = $language === 'hi'
                    ? "शेयर बाजार में लिस्टेड कंपनी से जुड़े विवाद—जैसे लाभांश (Dividends) न मिलना, शेयरों के ट्रांसफर में अड़चन, प्री-आईपीओ (Pre-IPO) शेयर विवाद, या प्रमोटर्स द्वारा धोखाधड़ी—में सेबी (SEBI), आरओसी (ROC) और एनसीएलटी (NCLT) में विधिक प्रतिनिधित्व की आवश्यकता होती है। कृपया कंपनी का नाम और अपना संपर्क नंबर साझा करें ताकि हमारे कॉर्पोरेट अधिवक्ता आपसे संपर्क कर सकें।"
                    : "For grievances involving NSE/BSE listed companies—including uncredited dividends, disputed share transfers, fraudulent pre-IPO shares, sudden trading suspension, or promoter non-compliance—formal representation before SEBI, Registrar of Companies (ROC), and NCLT is recommended. Please share the company name and your contact number to connect with a legal specialist.";
                $actionLabel = $language === 'hi' ? 'कॉर्पोरेट वकील से परामर्श लें' : 'Consult Corporate Lawyer';
                break;

            case 'lawyer':
            case 'legal_consultation':
                $reply = $language === 'hi'
                    ? "हमारे लीगल पैनल में साइबर अपराध, शेयर बाजार विवाद, सेबी कंप्लायंस और बैंक खाता अनफ्रीज करने के विशेषज्ञ अनुभवी अधिवक्ता शामिल हैं। लीगल टीम से तत्काल परामर्श के लिए कृपया अपना 10 अंकों का मोबाइल नंबर साझा करें या नीचे दिए गए बटन पर क्लिक करके परामर्श बुक करें।"
                    : "Our legal panel includes experienced advocates specializing in cyber fraud, stock market disputes, SEBI compliance, and bank account freeze representations. To schedule an urgent consultation with our legal team, please provide your 10-digit mobile number or click below to book directly.";
                $actionLabel = $language === 'hi' ? 'वकील से अभी परामर्श लें' : 'Book Lawyer Consultation Now';
                break;

            case 'other':
            default:
                if (preg_match('/broker|demat|trading|zerodha|groww|angel/i', $text)) {
                    $category = 'stock_broker';
                    $reply = $language === 'hi'
                        ? "स्टॉक ब्रोकर विवादों में कानूनी नोटिस और सेबी की विधिक प्रक्रिया आवश्यक होती है। कृपया ब्रोकर का नाम और नुकसान की राशि बताएं।"
                        : "For stock broker disputes, legal representation and formal SEBI filing are recommended. Please share the broker name and loss amount.";
                } elseif (preg_match('/telegram|whatsapp|advisory|tip|research analyst|calls/i', $text)) {
                    $category = 'advisory';
                    $reply = $language === 'hi'
                        ? "फर्जी एडवाइजरी और टेलीग्राम टिप्स स्कैम में कानूनी नोटिस भेजा जा सकता है। कृपया एडवाइजर या चैनल का नाम साझा करें।"
                        : "For fake advisory and Telegram tip schemes, formal recovery notices can be issued. Please share the advisor or channel details.";
                } elseif (preg_match('/share|dividend|ipo|listed|promoter/i', $text)) {
                    $category = 'listed_company';
                    $reply = $language === 'hi'
                        ? "लिस्टेड कंपनी के खिलाफ कानूनी कार्यवाही के लिए कंपनी का नाम और शेयर विवरण साझा करें।"
                        : "For listed company grievances, please provide the company name and share details.";
                } else {
                    $category = 'other';
                    $reply = $language === 'hi'
                        ? "हम ऑनलाइन धोखाधड़ी, बैंकिंग फ्रॉड, और विधिक विवादों के पीड़ितों की सहायता करते हैं। कृपया बताएं कि आपके साथ क्या समस्या हुई, और अपना संपर्क नंबर साझा करें ताकि हमारी टीम आपकी मदद कर सके।"
                        : "We help victims of online fraud, stock market disputes, and legal grievances. Please describe what happened along with your contact number so our legal desk can review your case.";
                }
                break;
        }

        return [
            'category' => $category ?? 'other',
            'reply' => $reply,
            'action_link' => $actionLink,
            'action_label' => $actionLabel,
            'requires_urgent_lawyer' => true,
            'detected_loss' => $detectedLoss,
        ];
    }
}
