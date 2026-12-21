@php /** @var \App\Models\Scam $scam */ @endphp

<div class="card mb-3">
    <div class="card-body">
        <div class="h2 card-title">
            Case Lifecycle
        </div>
        <div class="h3 t-3">
            @if ($scam->activities->isNotEmpty())
                <div class="timeline_container">
                    <ul class="timeline_ul">
                        @foreach ($scam->activities as $activity)
                            <li class="timeline_li">
                                @if ($at = $activity->created_at)
                                    <div class="timeline_time">
                                        {{ format_date($at) }}
                                        @if ($activity->user)
                                            by
                                            <span class="text-primary">
                                                {{ $activity->user->name_with_username }} (ID:{{ $activity->user->id }})
                                            </span>
                                        @endif
                                    </div>
                                @endif
                                <p class="timeline_p">
                                    {{ $activity->description }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <span class="text-secondary">
                    <i class=" fs-3 me-2 ti ti-clock-x"></i>
                    No Activity!
                </span>
            @endif
    </div>
</div>

<!-- Real-Time Chat Component for this Project / Deal -->
<div class="card mb-3">
    <div class="card-body p-0">
        @php
            // Create a specific chat room for this Scam case if it doesn't exist
            $chatName = 'Discussion: Case #' . $scam->id;
            $conversation = \App\Models\Conversation::firstOrCreate(
                ['name' => $chatName],
                ['is_group' => true]
            );
        @endphp
        
        <livewire:chat-window :conversation="$conversation" />
    </div>
</div>