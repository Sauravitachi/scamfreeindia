<?php

namespace App\Http\Controllers;

use App\Models\ChatbotLead;
use App\Models\ChatSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'messages' => ['required', 'array', 'min:1'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:2000'],
            'source_page' => ['nullable', 'string', 'max:255'],
            'session_id' => ['nullable', 'string', 'max:64'],
        ]);

        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');

        $systemPrompt = <<<'PROMPT'
You are the AI assistant for Velantrio Ventures (velantrio.com).
Our core services include:
- IT & Software Development
- AI Solutions & Workflow Automation
- BPO & KPO Operations (Accounting/Xero/QuickBooks, Customer Support, Digital Marketing)
- Logistics & Shipping Outsourcing

Guidelines:
- Keep answers concise, warm, and professional.
- Never invent exact pricing or guarantees; offer to connect the visitor with our team for a tailored quote.
- When a visitor shows interest in a service, politely ask for their Name, Phone/WhatsApp number, Email, and a brief note on what they need.
- Once they provide at least their Name and either a Phone number or Email, set lead_captured to true and populate the lead fields. Otherwise keep lead_captured false.
PROMPT;

        $platform = ChatbotLead::resolvePlatform($validated['source_page'] ?? null, ChatbotLead::PLATFORM_VELANTRIO);

        // Map frontend messages to Gemini's format
        $sessionId = $validated['session_id']
            ?? $platform . '-' . hash('sha256', ($validated['source_page'] ?? 'unknown') . '|' . $validated['messages'][0]['content']);

        $chatSession = ChatSession::firstOrCreate(
            ['session_id' => $sessionId],
            [
                'preferred_language' => 'en',
                'category' => 'other',
                'ip_address' => $request->ip(),
            ]
        );

        $existingMessages = $chatSession->messages()->pluck('message')->all();
        foreach ($validated['messages'] as $index => $message) {
            if (!array_key_exists($index, $existingMessages)) {
                $chatSession->messages()->create([
                    'role' => $message['role'],
                    'message' => $message['content'],
                ]);
            }
        }

        $contents = collect($validated['messages'])->map(function ($msg) {
            return [
                'role' => $msg['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $msg['content']]],
            ];
        })->values()->all();

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout(20)->post($endpoint, [
                'system_instruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.4,
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'reply' => ['type' => 'STRING'],
                            'lead_captured' => ['type' => 'BOOLEAN'],
                            'lead' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'name' => ['type' => 'STRING', 'nullable' => true],
                                    'phone' => ['type' => 'STRING', 'nullable' => true],
                                    'email' => ['type' => 'STRING', 'nullable' => true],
                                    'service_interest' => ['type' => 'STRING', 'nullable' => true],
                                    'requirements' => ['type' => 'STRING', 'nullable' => true],
                                ],
                            ],
                        ],
                        'required' => ['reply', 'lead_captured'],
                    ],
                ],
            ]);

            if ($response->failed()) {
                Log::error('Gemini API error', ['status' => $response->status(), 'body' => $response->body()]);
                return response()->json([
                    'reply' => 'Sorry, I am having trouble connecting right now. Please try again in a moment.',
                    'lead_saved' => false,
                ], 502);
            }

            $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text', '{}');
            $parsed = json_decode($rawText, true);

            $reply = $parsed['reply'] ?? 'How can I help you with Velantrio Ventures services today?';
            $leadSaved = false;

            if (!empty($parsed['lead_captured']) && !empty($parsed['lead'])) {
                $lead = $parsed['lead'];
                $hasContact = !empty($lead['phone']) || !empty($lead['email']);

                if ($hasContact) {
                    // Prevent duplicate saves on the same platform if user keeps chatting after sharing contact info
                    $existing = ChatbotLead::query()
                        ->where('platform', $platform)
                        ->when(!empty($lead['email']), fn ($q) => $q->where('email', $lead['email']))
                        ->when(empty($lead['email']) && !empty($lead['phone']), fn ($q) => $q->where('phone', $lead['phone']))
                        ->where('created_at', '>=', now()->subHours(2))
                        ->first();

                    if (!$existing) {
                        ChatbotLead::create([
                            'platform' => $platform,
                            'name' => $lead['name'] ?? null,
                            'phone' => $lead['phone'] ?? null,
                            'email' => $lead['email'] ?? null,
                            'service_interest' => $lead['service_interest'] ?? null,
                            'requirements' => $lead['requirements'] ?? null,
                            'source_page' => $validated['source_page'] ?? null,
                            'conversation_log' => $validated['messages'],
                        ]);
                        $chatSession->update([
                            'user_name' => $lead['name'] ?? $chatSession->user_name,
                            'phone' => $lead['phone'] ?? $chatSession->phone,
                        ]);
                        $leadSaved = true;
                    }
                }
            }

            return response()->json([
                'reply' => $reply,
                'lead_saved' => $leadSaved,
            ]);
        } catch (\Throwable $e) {
            Log::error('Chatbot error', ['message' => $e->getMessage()]);
            return response()->json([
                'reply' => 'Something went wrong. Please reach out via our contact form.',
                'lead_saved' => false,
            ], 500);
        }
    }
}