<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChatSession;
use App\Services\ResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatSessionController extends \App\Foundation\Controller
{
    public function __construct(
        protected ResponseService $responseService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = ChatSession::query()->withCount('messages')->latest();

            if ($request->filled('filter_category')) {
                $category = $request->input('filter_category');
                if ($category === 'stock_broker') {
                    $query->whereIn('category', ['stock_broker', 'stock_broker_issue']);
                } elseif ($category === 'advisory') {
                    $query->whereIn('category', ['advisory', 'advisory_issue']);
                } elseif ($category === 'listed_company') {
                    $query->whereIn('category', ['listed_company', 'listed_company_issue']);
                } elseif ($category === 'lawyer') {
                    $query->whereIn('category', ['lawyer', 'legal_consultation']);
                } elseif ($category === 'other') {
                    $query->whereNotIn('category', ['stock_broker', 'stock_broker_issue', 'advisory', 'advisory_issue', 'listed_company', 'listed_company_issue', 'lawyer', 'legal_consultation']);
                } else {
                    $query->where('category', $category);
                }
            }

            if ($request->filled('filter_language')) {
                $query->where('preferred_language', $request->input('filter_language'));
            }

            if ($request->filled('filter_has_phone')) {
                if ($request->input('filter_has_phone') === '1') {
                    $query->whereNotNull('phone')->where('phone', '!=', '');
                } else {
                    $query->where(function ($q) {
                        $q->whereNull('phone')->orWhere('phone', '');
                    });
                }
            }

            return datatables()->eloquent($query)
                ->addColumn('category_badge', function (ChatSession $session) {
                    return '<span class="' . $session->category_badge_class . ' px-2 py-1 font-weight-bold">' . e($session->category_label) . '</span>';
                })
                ->addColumn('messages_count', function (ChatSession $session) {
                    return $session->messages_count ?? 0;
                })
                ->addColumn('created_at_formatted', function (ChatSession $session) {
                    return $session->created_at ? $session->created_at->format('d M, Y h:i A') : '-';
                })
                ->addColumn('phone_display', function (ChatSession $session) {
                    if ($session->phone) {
                        return '<a href="tel:' . e($session->phone) . '" class="text-primary font-weight-bold">' . e($session->phone) . '</a>';
                    }
                    return '<span class="text-muted italic">Not provided</span>';
                })
                ->addColumn('loss_display', function (ChatSession $session) {
                    if ($session->loss_amount) {
                        return '<span class="text-danger font-weight-bold">₹' . number_format($session->loss_amount, 2) . '</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('actions', function (ChatSession $session) {
                    $url = route('admin.chat-sessions.transcript', $session);
                    return '<button type="button" class="btn btn-sm btn-outline-primary btn-view-session-chat" data-url="' . $url . '"><i class="ti ti-messages mr-1"></i> Transcript (' . ($session->messages_count ?? 0) . ')</button>';
                })
                ->rawColumns(['category_badge', 'phone_display', 'loss_display', 'actions'])
                ->toJson();
        }

        $categories = [
            'stock_broker'   => 'Stock Broker Issue',
            'advisory'       => 'Advisory Issue',
            'listed_company' => 'Listed Company Issue',
            'lawyer'         => 'Lawyer Consultation',
            'other'          => 'Other',
        ];

        $counts = [
            'total'          => ChatSession::count(),
            'stock_broker'   => ChatSession::whereIn('category', ['stock_broker', 'stock_broker_issue'])->count(),
            'advisory'       => ChatSession::whereIn('category', ['advisory', 'advisory_issue'])->count(),
            'listed_company' => ChatSession::whereIn('category', ['listed_company', 'listed_company_issue'])->count(),
            'lawyer'         => ChatSession::whereIn('category', ['lawyer', 'legal_consultation'])->count(),
            'other'          => ChatSession::whereNotIn('category', ['stock_broker', 'stock_broker_issue', 'advisory', 'advisory_issue', 'listed_company', 'listed_company_issue', 'lawyer', 'legal_consultation'])->count(),
        ];

        return view('admin.chat-sessions.index', compact('categories', 'counts'));
    }

    public function transcript(ChatSession $chatSession): JsonResponse
    {
        $chatSession->load([
            'messages' => function ($query) {
                $query->orderBy('created_at', 'asc');
            },
            'scamLead'
        ]);

        $html = view('admin.chat-sessions.transcript_modal', [
            'session' => $chatSession,
        ])->render();

        return $this->responseService->json(success: true, html: $html);
    }
}
