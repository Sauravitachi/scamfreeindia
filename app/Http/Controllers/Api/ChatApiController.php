<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\ScamLead;
use App\Models\ScamSource;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatApiController extends Controller
{
    protected ChatbotService $botService;

    public function __construct(ChatbotService $botService)
    {
        $this->botService = $botService;
    }

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id'         => 'required|string|max:64',
            'message'            => 'required|string|max:1000',
            'category'           => 'nullable|string|max:60',
            'preferred_language' => 'nullable|in:en,hi',
            'phone'              => 'nullable|string|max:20',
            'amount'             => 'nullable|numeric',
        ]);

        $sessionId = $validated['session_id'];
        $messageText = trim($validated['message']);
        $lang = $validated['preferred_language'] ?? 'en';
        $category = $validated['category'] ?? null;

        $session = ChatSession::firstOrCreate(
            ['session_id' => $sessionId],
            [
                'preferred_language' => $lang,
                'category'           => $category ?? 'other',
                'ip_address'         => $request->ip(),
            ]
        );

        if (!empty($validated['preferred_language'])) {
            $session->preferred_language = $validated['preferred_language'];
        }

        if (!empty($category)) {
            $session->category = $category;
        }

        if (!empty($validated['amount'])) {
            $session->loss_amount = $validated['amount'];
        }

        // Detect Indian 10-digit phone number
        if (preg_match('/\b[6-9]\d{9}\b/', $messageText, $matches)) {
            $session->phone = $matches[0];
        } elseif (!empty($validated['phone'])) {
            $session->phone = $validated['phone'];
        }

        // Link with ScamLead if phone is present and not linked yet
        if (!empty($session->phone) && empty($session->scam_lead_id)) {
            try {
                $lead = ScamLead::wherePhoneDetails($session->phone, 'in')->first();
                if (!$lead) {
                    $source = ScamSource::firstOrCreate(
                        ['slug' => 'chatbot'],
                        ['title' => 'Chatbot']
                    );

                    $lead = ScamLead::create([
                        'name'                 => $session->user_name ?? 'Chatbot Visitor',
                        'phone_number'         => $session->phone,
                        'dial_code'            => '91',
                        'country_code'         => 'in',
                        'scam_amount'          => $session->loss_amount,
                        'scam_source_id'       => $source->id,
                        'customer_description' => 'Inquiry category: ' . ($session->category_label ?? $session->category),
                    ]);
                }
                $session->scam_lead_id = $lead->id;
            } catch (\Throwable $e) {
                Log::warning('Error linking ChatSession to ScamLead: ' . $e->getMessage());
            }
        }

        // Record User Message
        $session->messages()->create([
            'role'    => 'user',
            'message' => $messageText,
        ]);

        // Generate Bot Response
        $aiResult = $this->botService->generateResponse($messageText, $session->preferred_language, $session->category);

        if (!empty($aiResult['category']) && (empty($session->category) || $session->category === 'other')) {
            $session->category = $aiResult['category'];
        }

        $session->requires_urgent_lawyer = $aiResult['requires_urgent_lawyer'] ?? false;

        if (!empty($aiResult['detected_loss']) && empty($session->loss_amount)) {
            $session->loss_amount = $aiResult['detected_loss'];
        }

        $session->save();

        // Record Assistant Message
        $session->messages()->create([
            'role'         => 'assistant',
            'message'      => $aiResult['reply'],
            'action_link'  => $aiResult['action_link'] ?? null,
            'action_label' => $aiResult['action_label'] ?? null,
        ]);

        return response()->json([
            'status'         => 'success',
            'reply'          => $aiResult['reply'],
            'category'       => $session->category,
            'category_label' => $session->category_label,
            'action'         => [
                'link'  => $aiResult['action_link'] ?? null,
                'label' => $aiResult['action_label'] ?? null,
            ],
            'session'        => [
                'id'             => $session->session_id,
                'category'       => $session->category,
                'category_label' => $session->category_label,
                'phone'          => $session->phone,
            ]
        ]);
    }
}
