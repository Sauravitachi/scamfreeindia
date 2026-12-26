<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class ChatWindow extends Component
{
    use WithFileUploads;

    public const STICKERS = ['👍', '🙏', '👏', '✅', '😀', '😂', '😍', '🤔', '😢', '😮', '🎉', '🔥', '🚀', '❤️', '⚡', '🤖'];

    protected const IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    protected const FILES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'zip', 'mp3', 'm4a', 'ogg', 'wav', 'mp4', 'mov'];

    protected const PAGE_SIZE = 50;

    // Kept in the address, so a refresh keeps the chat open and the phone's back button closes it
    #[Url(as: 'user', history: true)]
    public $selectedUserId = null;

    public string $search = '';

    public $attachment = null;

    public int $limit = self::PAGE_SIZE;

    public function mount(): void
    {
        $this->markAsRead();
    }

    public function selectUser(int $userId): void
    {
        $this->selectedUserId = $userId;
        $this->updatedSelectedUserId();
    }

    public function closeChat(): void
    {
        $this->selectedUserId = null;
        $this->updatedSelectedUserId();
    }

    public function updatedSelectedUserId(): void
    {
        $this->reset('attachment', 'limit');
        $this->resetErrorBag();
        $this->markAsRead();
    }

    public function updatedAttachment(): void
    {
        $this->checkAttachment();
    }

    public function removeAttachment(): void
    {
        $this->reset('attachment');
        $this->resetErrorBag();
    }

    public function loadEarlier(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    /**
     * Called every few seconds by the page. Messages count as read only while the page is visible.
     */
    public function refreshChat(bool $visible = true): void
    {
        if ($visible) {
            $this->markAsRead();
        }
    }

    /**
     * @return bool Whether it was sent, so the page can give the text back if it was not
     */
    public function sendMessage(string $text = ''): bool
    {
        $text = trim($text);
        $this->resetErrorBag();

        if (mb_strlen($text) > 4000) {
            $this->addError('message', 'This message is too long. The limit is 4,000 characters.');

            return false;
        }

        if ($this->attachment) {
            $this->checkAttachment();
        }

        if (($text === '' && ! $this->attachment) || ! $this->canSend()) {
            return false;
        }

        if ($this->attachment) {
            $extension = strtolower($this->attachment->getClientOriginalExtension());
            $name = Str::limit(Str::slug(pathinfo($this->attachment->getClientOriginalName(), PATHINFO_FILENAME)), 80, '') ?: 'file';
            // The folder is random so that links cannot be guessed; the file keeps a readable name
            $path = $this->attachment->storeAs('chat-attachments/'.Str::random(40), "{$name}.{$extension}", 'public');
            $this->store($path, in_array($extension, self::IMAGES) ? 'image' : 'file');
            $this->reset('attachment');
        }

        if ($text !== '') {
            $this->store($text, 'text');
        }

        return true;
    }

    public function sendSticker(string $sticker): void
    {
        if (in_array($sticker, self::STICKERS, true) && $this->canSend()) {
            $this->store($sticker, 'sticker');
        }
    }

    public function render(): View
    {
        $person = $this->person();
        $conversation = $person ? $this->conversationWith($person) : null;

        // One extra row shows whether there are earlier messages
        $messages = $conversation?->messages()->latest('id')->limit($this->limit + 1)->get() ?? collect();

        return view('livewire.chat-window', [
            'person' => $person,
            'people' => $this->people(),
            'messages' => $messages->take($this->limit)->reverse()->values(),
            'hasEarlier' => $messages->count() > $this->limit,
            'readUntil' => $conversation?->participants->firstWhere('participant_id', $person->id)?->last_read_at,
            'latestIncomingId' => (int) Message::whereIn('conversation_id', $this->myConversations()->select('conversation_id'))
                ->where('sender_id', '!=', Auth::id())
                ->max('id'),
        ]);
    }

    protected function person(): ?User
    {
        $id = (int) $this->selectedUserId;

        return $id && $id !== Auth::id() ? User::find($id) : null;
    }

    protected function canSend(): bool
    {
        return (bool) $this->person()?->status;
    }

    protected function checkAttachment(): void
    {
        $types = implode(',', [...self::IMAGES, ...self::FILES]);

        try {
            $this->validate(
                ['attachment' => ['file', 'max:10240', "mimes:{$types}", "extensions:{$types}"]],
                [
                    'attachment.max' => 'This file is too big. The limit is 10 MB.',
                    'attachment.*' => 'This type of file cannot be sent. Use a photo, PDF, Office document, audio, video or zip file.',
                ],
            );
        } catch (ValidationException $e) {
            $this->reset('attachment');

            throw $e;
        }
    }

    protected function myConversations()
    {
        return ConversationParticipant::where('participant_type', User::class)->where('participant_id', Auth::id());
    }

    protected function conversationWith(User $person): ?Conversation
    {
        return Conversation::where('is_group', false)
            ->whereIn('id', $this->myConversations()->select('conversation_id'))
            ->whereHas('participants', fn ($q) => $q->where('participant_type', User::class)->where('participant_id', $person->id))
            ->with('participants')
            ->oldest('id')
            ->first();
    }

    protected function store(string $body, string $type): void
    {
        DB::transaction(function () use ($body, $type) {
            $person = $this->person();
            // Two people writing to each other for the first time must not create two conversations
            User::whereIn('id', [Auth::id(), $person->id])->orderBy('id')->lockForUpdate()->get(['id']);

            $conversation = $this->conversationWith($person);

            if (! $conversation) {
                $conversation = Conversation::create(['name' => null, 'is_group' => false]);
                $conversation->participants()->createMany(array_map(
                    fn ($id) => ['participant_type' => User::class, 'participant_id' => $id],
                    [Auth::id(), $person->id],
                ));
            }

            $conversation->messages()->create([
                'sender_type' => User::class,
                'sender_id' => Auth::id(),
                'body' => $body,
                'type' => $type,
            ]);
        });

        $this->markAsRead();
    }

    protected function markAsRead(): void
    {
        $person = $this->person();
        $conversation = $person ? $this->conversationWith($person) : null;
        $latest = $conversation?->messages()->max('created_at');

        if ($latest) {
            $this->myConversations()
                ->where('conversation_id', $conversation->id)
                ->where(fn ($q) => $q->whereNull('last_read_at')->orWhere('last_read_at', '<', $latest))
                ->update(['last_read_at' => $latest]);
        }
    }

    /**
     * Everyone who can be messaged, most recent chat first, then by name.
     */
    protected function people(): Collection
    {
        $conversations = Conversation::where('is_group', false)
            ->whereIn('id', $this->myConversations()->select('conversation_id'))
            ->whereHas('messages')
            ->with(['participants', 'lastMessage'])
            ->get()
            ->keyBy(fn (Conversation $c) => $c->participants->firstWhere('participant_id', '!=', Auth::id())?->participant_id);

        $unread = Message::query()
            ->join('conversation_participants as me', 'me.conversation_id', '=', 'messages.conversation_id')
            ->where('me.participant_type', User::class)
            ->where('me.participant_id', Auth::id())
            ->where('messages.sender_id', '!=', Auth::id())
            ->where(fn ($q) => $q->whereNull('me.last_read_at')->orWhereColumn('messages.created_at', '>', 'me.last_read_at'))
            ->groupBy('messages.conversation_id')
            ->selectRaw('messages.conversation_id, count(*) as total')
            ->pluck('total', 'conversation_id');

        return User::whereKeyNot(Auth::id())
            ->where(fn ($q) => $q->where('status', true)->orWhereIn('id', $conversations->keys()->filter()))
            ->when(trim($this->search), fn ($q, $search) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($conversations, $unread) {
                $conversation = $conversations->get($user->id);

                return (object) [
                    'user' => $user,
                    'last' => $conversation?->lastMessage,
                    'unread' => $unread->get($conversation?->id, 0),
                ];
            })
            ->sortByDesc(fn ($row) => $row->last?->id ?? 0)
            ->values();
    }
}
