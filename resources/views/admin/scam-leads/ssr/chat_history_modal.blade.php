<div class="chat-transcript-container p-3">
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
        <div>
            <h4 class="m-0 font-weight-bold text-dark">
                <i class="ti ti-messages text-primary mr-1"></i> Chat Transcript: {{ $lead->full_phone_number }}
            </h4>
            <div class="text-muted small mt-1">
                <span>Total Sessions: <strong>{{ $sessions->count() }}</strong></span>
                @if($lead->scam_amount)
                    <span class="ml-2">| Claimed Loss: <strong class="text-danger">₹{{ number_format($lead->scam_amount, 2) }}</strong></span>
                @endif
            </div>
        </div>
        <div>
            <span class="badge bg-blue-lt text-uppercase font-weight-bold">
                {{ $lead->scamSource?->title ?? 'Chatbot' }}
            </span>
        </div>
    </div>

    @forelse($sessions as $session)
        <div class="card mb-3 shadow-none border">
            <div class="card-header py-2 px-3 bg-light d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small">Session:</span>
                    <code class="text-primary font-weight-bold">{{ $session->session_id }}</code>
                    <span class="badge bg-secondary-lt ml-2">{{ strtoupper($session->preferred_language) }}</span>
                </div>
                <div>
                    <span class="badge {{ $session->category_badge_class }} py-1 px-2 font-weight-bold">
                        <i class="ti ti-tag mr-1"></i> {{ $session->category_label }}
                    </span>
                    <span class="text-muted small ml-2">{{ $session->created_at->format('d M, Y h:i A') }}</span>
                </div>
            </div>

            <div class="card-body p-3" style="max-height: 380px; overflow-y: auto; background-color: #f8fafc;">
                @forelse($session->messages as $msg)
                    <div class="d-flex mb-3 {{ $msg->role === 'user' ? 'justify-content-end' : 'justify-content-start' }}">
                        <div class="p-2.5 rounded shadow-sm" style="max-width: 82%; font-size: 0.85rem; {{ $msg->role === 'user' ? 'background: #206bc4; color: #fff; border-bottom-right-radius: 2px;' : 'background: #ffffff; color: #1e293b; border: 1px solid #e2e8f0; border-bottom-left-radius: 2px;' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="opacity: 0.8; font-size: 0.72rem; font-weight: 600;">
                                <span>{{ $msg->role === 'user' ? '👤 Visitor' : '🤖 Velantrio AI' }}</span>
                                <span class="ml-2">{{ $msg->created_at->format('h:i A') }}</span>
                            </div>
                            <div style="white-space: pre-wrap; line-height: 1.45;">{{ $msg->message }}</div>
                            @if($msg->action_link)
                                <div class="mt-2 pt-1 border-top" style="border-color: rgba(255,255,255,0.2) !important;">
                                    <span class="badge bg-white text-dark small font-weight-bold">
                                        Action: {{ $msg->action_label ?? $msg->action_link }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-3 small">No messages recorded in this session.</div>
                @endforelse
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-4">
            <i class="ti ti-message-off fs-1 d-block mb-2"></i>
            No active chat sessions associated with this lead.
        </div>
    @endforelse
</div>
