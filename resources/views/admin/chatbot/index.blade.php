@use(Diglactic\Breadcrumbs\Breadcrumbs)
@use(App\Models\ChatbotLead)

@extends('admin.layouts.app', [
    'pageTitle' => 'Chatbot Leads',
    'breadcrumbs' => Breadcrumbs::render('admin.settings.chatbot.leads'),
    'buttons' => [
        [
            'label' => 'Chatbot Settings',
            'icon' => 'ti ti-settings',
            'variant' => 'outline-primary',
            'url' => route('admin.settings.chatbot'),
        ],
    ],
])

@php
    $activePlatform = $activePlatform ?? 'all';
    $counts = $counts ?? [
        'all' => $leads->total(),
        'scamfree' => 0,
        'velantrio' => 0,
    ];
@endphp

@section('content')
    <!-- Platform Filter KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4">
            <a href="{{ route('admin.settings.chatbot.leads') }}" class="text-decoration-none d-block h-100">
                <div class="card sf-kpi-card sf-tone-primary {{ $activePlatform === 'all' ? 'border-primary shadow-sm' : '' }}"
                    style="{{ $activePlatform === 'all' ? 'border-color: var(--sf-cobalt) !important;' : '' }}">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="sf-kpi-label">All Platforms</div>
                            <div class="sf-kpi-value">{{ number_format($counts['all']) }}</div>
                        </div>
                        <div class="sf-kpi-icon">
                            <i class="ti ti-messages"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-lg-4">
            <a href="{{ route('admin.settings.chatbot.leads', ['platform' => ChatbotLead::PLATFORM_SCAMFREE]) }}" class="text-decoration-none d-block h-100">
                <div class="card sf-kpi-card sf-tone-success"
                    style="{{ $activePlatform === ChatbotLead::PLATFORM_SCAMFREE ? 'border-color: var(--sf-emerald) !important;' : '' }}">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="sf-kpi-label">ScamFree India</div>
                            <div class="sf-kpi-value">{{ number_format($counts['scamfree']) }}</div>
                        </div>
                        <div class="sf-kpi-icon">
                            <i class="ti ti-shield-check"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-lg-4">
            <a href="{{ route('admin.settings.chatbot.leads', ['platform' => ChatbotLead::PLATFORM_VELANTRIO]) }}" class="text-decoration-none d-block h-100">
                <div class="card sf-kpi-card sf-tone-purple"
                    style="{{ $activePlatform === ChatbotLead::PLATFORM_VELANTRIO ? 'border-color: var(--sf-indigo) !important;' : '' }}">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="sf-kpi-label">Velantrio Ventures</div>
                            <div class="sf-kpi-value">{{ number_format($counts['velantrio']) }}</div>
                        </div>
                        <div class="sf-kpi-icon">
                            <i class="ti ti-sparkles"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="card-title">
                    @if ($activePlatform === ChatbotLead::PLATFORM_SCAMFREE)
                        ScamFree India chatbot enquiries
                    @elseif ($activePlatform === ChatbotLead::PLATFORM_VELANTRIO)
                        Velantrio Ventures chatbot enquiries
                    @else
                        Visitor enquiries captured across both platforms
                    @endif
                </h3>
            </div>

            <div class="btn-group" role="group" aria-label="Filter chatbot platform">
                <a href="{{ route('admin.settings.chatbot.leads') }}"
                    class="btn btn-sm {{ $activePlatform === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">
                    All ({{ number_format($counts['all']) }})
                </a>
                <a href="{{ route('admin.settings.chatbot.leads', ['platform' => ChatbotLead::PLATFORM_SCAMFREE]) }}"
                    class="btn btn-sm {{ $activePlatform === ChatbotLead::PLATFORM_SCAMFREE ? 'btn-primary' : 'btn-outline-primary' }}">
                    <i class="ti ti-shield-check me-1"></i>ScamFree ({{ number_format($counts['scamfree']) }})
                </a>
                <a href="{{ route('admin.settings.chatbot.leads', ['platform' => ChatbotLead::PLATFORM_VELANTRIO]) }}"
                    class="btn btn-sm {{ $activePlatform === ChatbotLead::PLATFORM_VELANTRIO ? 'btn-primary' : 'btn-outline-primary' }}">
                    <i class="ti ti-sparkles me-1"></i>Velantrio ({{ number_format($counts['velantrio']) }})
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th>Platform</th>
                        <th>Visitor</th>
                        <th>Phone Number</th>
                        <th>Issue / Service</th>
                        <th>Conversation</th>
                        <th>Started At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        @php
                            $isScamfree = $lead->resolved_platform === ChatbotLead::PLATFORM_SCAMFREE;
                            $sourceHost = $lead->source_page ? (parse_url($lead->source_page, PHP_URL_HOST) ?: $lead->source_page) : null;
                            $conversation = is_array($lead->conversation_log) ? $lead->conversation_log : [];
                        @endphp
                        <tr>
                            <td class="text-nowrap">
                                @if ($isScamfree)
                                    <span class="badge bg-soft-success">
                                        <i class="ti ti-shield-check me-1"></i>{{ $lead->platform_label }}
                                    </span>
                                @else
                                    <span class="badge bg-soft-primary">
                                        <i class="ti ti-sparkles me-1"></i>{{ $lead->platform_label }}
                                    </span>
                                @endif
                                @if ($sourceHost)
                                    <div class="small text-muted mt-1">{{ $sourceHost }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $lead->name ?: 'Chatbot Visitor' }}</div>
                                @if ($lead->email)
                                    <div class="small text-muted">{{ $lead->email }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if ($lead->phone)
                                    <a href="tel:{{ $lead->phone }}" class="text-decoration-none tabular-nums">
                                        {{ $lead->phone }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                {{ $lead->service_interest ?: '—' }}
                            </td>
                            <td style="min-width: 240px;">
                                <details>
                                    <summary class="text-primary cursor-pointer fw-semibold">
                                        View transcript ({{ count($conversation) }} messages)
                                    </summary>
                                    <div class="border rounded-3 p-2 mt-2" style="max-height: 280px; overflow-y: auto; background: var(--sf-surface-alt);">
                                        @forelse ($conversation as $message)
                                            @php $isUser = ($message['role'] ?? '') === 'user'; @endphp
                                            <div class="mb-2 p-2 rounded-3"
                                                style="background: {{ $isUser ? 'var(--sf-surface)' : ($isScamfree ? 'var(--sf-emerald-soft)' : 'var(--sf-cobalt-softer)') }}; border: 1px solid var(--sf-border);">
                                                <div class="small fw-bold mb-1" style="color: {{ $isUser ? 'var(--sf-text-muted)' : ($isScamfree ? 'var(--sf-emerald)' : 'var(--sf-cobalt)') }};">
                                                    {{ $isUser ? 'Visitor' : $lead->platform_ai_label }}
                                                </div>
                                                <div class="text-wrap small" style="white-space: pre-wrap;">{{ $message['content'] ?? '' }}</div>
                                            </div>
                                        @empty
                                            <span class="text-muted small">No conversation transcript recorded.</span>
                                        @endforelse
                                    </div>
                                </details>
                            </td>
                            <td class="text-nowrap">{{ $lead->created_at?->format('d M Y, h:i A') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                @if ($activePlatform === ChatbotLead::PLATFORM_SCAMFREE)
                                    No ScamFree India chatbot leads have been captured yet.
                                @elseif ($activePlatform === ChatbotLead::PLATFORM_VELANTRIO)
                                    No Velantrio Ventures chatbot leads have been captured yet.
                                @else
                                    No chatbot leads have been captured yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($leads->hasPages())
            <div class="card-footer d-flex justify-content-end">
                {{ $leads->links() }}
            </div>
        @endif
    </div>
@endsection
