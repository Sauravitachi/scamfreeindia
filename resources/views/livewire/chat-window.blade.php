@php
    use App\Livewire\ChatWindow;

    $when = fn ($date) => match (true) {
        $date->isToday() => $date->format('h:i A'),
        $date->isYesterday() => 'Yesterday',
        $date->isCurrentYear() => $date->format('d M'),
        default => $date->format('d M Y'),
    };
    // Escaped first, so only the links added here are HTML
    $withLinks = fn ($text) => preg_replace('~https?://[^\s<]+~i', '<a href="$0" target="_blank" rel="noopener noreferrer">$0</a>', e($text));
@endphp

<div class="chat {{ $person ? 'chat-open' : '' }}" x-data="chatWindow">
    <aside class="chat-people" aria-label="People">
        <div class="chat-search">
            <i class="ti ti-search" aria-hidden="true"></i>
            <input type="search" class="form-control" wire:model.live.debounce.300ms="search" placeholder="Search people" aria-label="Search people">
        </div>
        <div class="chat-list">
            @forelse ($people as $row)
                <button type="button" class="chat-person {{ $person?->id === $row->user->id ? 'active' : '' }}"
                    wire:key="person-{{ $row->user->id }}" wire:click="selectUser({{ $row->user->id }})"
                    @if ($person?->id === $row->user->id) aria-current="true" @endif>
                    <x-chat.avatar :user="$row->user" />
                    <span class="chat-person-text">
                        <span class="chat-person-top">
                            <strong>{{ $row->user->name }}</strong>
                            @if ($row->last)
                                <small>{{ $when($row->last->created_at) }}</small>
                            @endif
                        </span>
                        <span class="chat-person-bottom">
                            <span class="chat-preview">
                                @if ($row->last)
                                    {{ $row->last->sender_id === auth()->id() ? 'You: ' : '' }}{{ match ($row->last->type) {
                                        'image' => 'Photo',
                                        'file' => basename($row->last->body),
                                        default => $row->last->body,
                                    } }}
                                @else
                                    No messages yet
                                @endif
                            </span>
                            @if ($row->unread)
                                <span class="chat-unread" aria-label="{{ $row->unread }} unread">{{ $row->unread > 99 ? '99+' : $row->unread }}</span>
                            @endif
                        </span>
                    </span>
                </button>
            @empty
                <p class="chat-none">{{ trim($search) ? 'Nobody found with that name.' : 'There is nobody to chat with yet.' }}</p>
            @endforelse
        </div>
    </aside>

    <section class="chat-main" aria-label="Messages" wire:loading.class="chat-loading" wire:target="selectUser, closeChat">
        @if ($person)
            <header class="chat-header">
                <button type="button" class="chat-icon chat-back" wire:click="closeChat" aria-label="Back to people"><i class="ti ti-arrow-left"></i></button>
                <x-chat.avatar :user="$person" />
                <div class="chat-title">
                    <strong>{{ $person->name }}</strong>
                    <small>
                        @if ($person->isLoggedIn())
                            Online
                        @elseif ($person->last_pinged_at)
                            Last seen {{ $person->last_pinged_at->diffForHumans() }}
                        @else
                            Offline
                        @endif
                    </small>
                </div>
                @if ($person->status)
                    <button type="button" class="chat-icon" onclick="CallCenter.start({{ $person->id }}, 'voice')" title="Voice call" aria-label="Voice call"><i class="ti ti-phone"></i></button>
                    <button type="button" class="chat-icon" onclick="CallCenter.start({{ $person->id }}, 'video')" title="Video call" aria-label="Video call"><i class="ti ti-video"></i></button>
                @endif
            </header>

            <div class="chat-messages" id="chat-messages" wire:key="messages-{{ $person->id }}" x-on:scroll.passive="scrolled"
                data-person="{{ $person->id }}" data-last="{{ $messages->last()?->id ?? 0 }}" data-mine="{{ $messages->last()?->sender_id === auth()->id() ? 1 : 0 }}">
                @if ($hasEarlier)
                    <button type="button" class="btn btn-sm chat-earlier" x-on:click="loadEarlier">Show earlier messages</button>
                @endif

                @forelse ($messages as $message)
                    @php
                        $mine = $message->sender_id === auth()->id();
                        $previous = $loop->first ? null : $messages[$loop->index - 1];
                        $newDay = ! $previous?->created_at->isSameDay($message->created_at);
                        $grouped = ! $newDay && $previous->sender_id === $message->sender_id && $previous->created_at->diffInMinutes($message->created_at) < 5;
                    @endphp
                    @if ($newDay)
                        <div class="chat-day" wire:key="day-{{ $message->created_at->toDateString() }}">
                            <span>{{ $message->created_at->isToday() ? 'Today' : ($message->created_at->isYesterday() ? 'Yesterday' : $message->created_at->format('d M Y')) }}</span>
                        </div>
                    @endif
                    <div class="chat-message {{ $mine ? 'mine' : '' }} {{ $grouped ? 'grouped' : '' }} {{ $message->type === 'sticker' ? 'sticker' : '' }}" wire:key="message-{{ $message->id }}">
                        @switch($message->type)
                            @case('image')
                                <a href="{{ asset('storage/' . $message->body) }}" target="_blank" rel="noopener" wire:ignore>
                                    <img src="{{ asset('storage/' . $message->body) }}" alt="Photo" loading="lazy" onerror="this.replaceWith('Photo not available')">
                                </a>
                            @break

                            @case('file')
                                <a class="chat-file" href="{{ asset('storage/' . $message->body) }}" target="_blank" rel="noopener">
                                    <i class="ti ti-file-download" aria-hidden="true"></i><span>{{ basename($message->body) }}</span>
                                </a>
                            @break

                            @case('sticker')
                                <span class="chat-sticker">{{ $message->body }}</span>
                            @break

                            @default
                                <span class="chat-text">{!! $withLinks($message->body) !!}</span>
                        @endswitch
                        <span class="chat-time" title="{{ $message->created_at->format('d M Y, h:i A') }}">
                            {{ $message->created_at->format('h:i A') }}
                            @if ($mine)
                                @php $read = $readUntil && $readUntil->gte($message->created_at) @endphp
                                <i class="ti {{ $read ? 'ti-checks' : 'ti-check' }}" role="img" aria-label="{{ $read ? 'Read' : 'Sent' }}" title="{{ $read ? 'Read' : 'Sent' }}"></i>
                            @endif
                        </span>
                    </div>
                @empty
                    <div class="chat-empty">
                        <x-chat.avatar :user="$person" class="large" />
                        <p>No messages yet. Say hello to {{ $person->name }}.</p>
                    </div>
                @endforelse
            </div>

            @if ($person->status)
                <form class="chat-composer" wire:key="composer-{{ $person->id }}" x-data="chatComposer({{ $person->id }})" x-on:submit.prevent="send"
                    x-on:livewire-upload-start="uploading = true; problem = ''" x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-cancel="uploading = false"
                    x-on:livewire-upload-error="uploading = false; problem = 'The file could not be uploaded. The limit is 10 MB.'">
                    <button type="button" class="btn btn-primary btn-sm chat-new" x-show="unseen" x-cloak x-on:click="toBottom">
                        <i class="ti ti-arrow-down me-1"></i> New messages
                    </button>

                    @error('attachment')
                        <div class="chat-problem" role="alert">{{ $message }}</div>
                    @enderror
                    @error('message')
                        <div class="chat-problem" role="alert">{{ $message }}</div>
                    @enderror
                    <div class="chat-problem" role="alert" x-show="problem" x-text="problem" x-cloak></div>
                    <div class="chat-attachment" x-show="uploading" x-cloak><span class="spinner-border spinner-border-sm"></span> Uploading file...</div>

                    @if ($attachment)
                        <div class="chat-attachment">
                            @if ($attachment->isPreviewable() && str_starts_with($attachment->getMimeType(), 'image/'))
                                <img src="{{ $attachment->temporaryUrl() }}" alt="">
                            @else
                                <i class="ti ti-file" aria-hidden="true"></i>
                            @endif
                            <span>{{ $attachment->getClientOriginalName() }}</span>
                            <button type="button" class="chat-icon" wire:click="removeAttachment" aria-label="Remove file"><i class="ti ti-x"></i></button>
                        </div>
                    @endif

                    <div class="chat-stickers" x-show="stickers" x-cloak x-on:click.outside="stickers = false" x-on:keydown.escape.window="stickers = false">
                        @foreach (ChatWindow::STICKERS as $sticker)
                            <button type="button" wire:click="sendSticker('{{ $sticker }}')" x-on:click="stickers = false" aria-label="Send {{ $sticker }}">{{ $sticker }}</button>
                        @endforeach
                    </div>

                    <div class="chat-input">
                        <input type="file" x-ref="file" wire:model="attachment" onclick="this.value = ''" hidden>
                        <button type="button" class="chat-icon" x-on:click="$refs.file.click()" title="Attach a file" aria-label="Attach a file"><i class="ti ti-paperclip"></i></button>
                        <button type="button" class="chat-icon" x-on:click.stop="stickers = !stickers" title="Stickers" aria-label="Stickers"><i class="ti ti-mood-smile"></i></button>
                        <textarea rows="1" maxlength="4000" x-ref="text" x-model="text" x-on:keydown.enter="enter" x-on:paste="paste" placeholder="Type a message" aria-label="Message"></textarea>
                        <button type="submit" class="chat-icon chat-send" x-bind:disabled="uploading || sending" title="Send" aria-label="Send"><i class="ti ti-send"></i></button>
                    </div>
                </form>
            @else
                <p class="chat-none">{{ $person->name }}'s account is switched off, so you can't send messages.</p>
            @endif
        @else
            <div class="chat-empty">
                <i class="ti ti-messages" aria-hidden="true"></i>
                <h3>Your messages</h3>
                <p>Choose a person to start chatting.</p>
            </div>
        @endif
    </section>

    <span hidden data-incoming="{{ $latestIncomingId }}"></span>
</div>
