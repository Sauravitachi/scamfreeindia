<?php

use App\Livewire\ChatWindow;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo('2027-01-05 13:30:00');

    [$this->asha, $this->ravi, $this->meera] = collect(['Asha', 'Ravi', 'Meera'])->map(fn ($name) => User::factory()->create([
        'name' => $name, 'username' => strtolower($name), 'phone_number' => fake()->unique()->numerify('98########'), 'status' => true,
    ]))->all();
});

function chatAs(User $user, ?User $with = null)
{
    $chat = Livewire::actingAs($user)->test(ChatWindow::class);

    return $with ? $chat->call('selectUser', $with->id) : $chat;
}

test('the chat page opens', function () {
    foreach (App\Constants\Permission::cases() as $permission) {
        Permission::findOrCreate($permission->value);
    }
    $this->asha->assignRole(Role::create(['name' => 'Staff'])->givePermissionTo('admin_panel'));

    $this->actingAs($this->asha)->get(route('admin.chat', ['user' => $this->ravi->id]))->assertOk()->assertSee('Say hello to Ravi');
    $this->actingAs($this->asha)->get(route('admin.chat', ['user' => 'abc']))->assertOk()->assertSee('Choose a person');
});

test('messages reach the other person, are counted as unread, then read', function () {
    chatAs($this->asha, $this->ravi)->call('sendMessage', 'Hello <b>Ravi</b> https://example.com/a?b=1&c=2')->assertReturned(true)
        ->assertSee('Hello &lt;b&gt;Ravi&lt;/b&gt;', false)
        ->assertSee('href="https://example.com/a?b=1&amp;c=2"', false)
        ->assertSee('01:30 PM')
        ->assertSee('aria-label="Sent"', false);

    $ravi = chatAs($this->ravi)->assertSee('1 unread')->assertDontSee('Say hello');
    chatAs($this->meera)->assertDontSee('Hello');

    $this->actingAs($this->ravi);
    $ravi->call('selectUser', $this->asha->id)->assertSee('Hello')->assertDontSee('1 unread');
    chatAs($this->asha, $this->ravi)->assertSee('aria-label="Read"', false);
    expect(Conversation::count())->toBe(1);
});

test('new messages appear on refresh and stay unread while the page is hidden', function () {
    chatAs($this->asha, $this->ravi)->call('sendMessage', 'First');
    $ravi = chatAs($this->ravi, $this->asha);

    $this->travel(1)->minutes();
    chatAs($this->asha, $this->ravi)->call('sendMessage', 'Second');

    $this->actingAs($this->ravi);
    $ravi->call('refreshChat', false)->assertSee('Second')->assertSee('1 unread');
    $ravi->call('refreshChat', true)->assertDontSee('1 unread');
});

test('opening a chat does not create an empty conversation', function () {
    chatAs($this->asha, $this->ravi)->assertSee('No messages yet');
    expect(Conversation::count())->toBe(0);
});

test('a file is sent together with its text and keeps its name', function () {
    chatAs($this->asha, $this->ravi)
        ->set('attachment', UploadedFile::fake()->create('FIR Copy.pdf', 20, 'application/pdf'))
        ->call('sendMessage', 'Please check')->assertReturned(true)
        ->assertSee('fir-copy.pdf')->assertSee('Please check')->assertSet('attachment', null);

    expect(Message::pluck('type')->all())->toBe(['file', 'text']);
    Storage::disk('public')->assertExists(Message::first()->body);
});

test('unsafe and oversized files are refused', function (string $name, int $size, string $mime) {
    chatAs($this->asha, $this->ravi)
        ->set('attachment', UploadedFile::fake()->create($name, $size, $mime))
        ->assertHasErrors('attachment')->assertSet('attachment', null);
})->with([['page.html', 5, 'text/plain'], ['run.php', 5, 'text/plain'], ['big.pdf', 11000, 'application/pdf']]);

test('empty, too long, unknown sticker and switched off people are refused', function () {
    $chat = chatAs($this->asha, $this->ravi);
    $chat->call('sendMessage', '   ')->assertReturned(false);
    $chat->call('sendMessage', str_repeat('a', 4001))->assertReturned(false)->assertSee('too long');
    $chat->call('sendSticker', '<script>');
    $this->ravi->update(['status' => false]);
    $chat->call('sendMessage', 'Hi')->assertReturned(false)->assertSee('switched off');
    chatAs($this->asha, $this->asha)->call('sendMessage', 'Hi')->assertReturned(false);
    expect(Message::count())->toBe(0);

    chatAs($this->asha, $this->meera)->call('sendSticker', '👍')->assertSee('👍');
});

test('the list is searchable and puts recent chats first', function () {
    chatAs($this->asha, $this->ravi)->call('sendMessage', 'Hi');
    chatAs($this->asha)->assertSeeInOrder(['Ravi', 'Meera'])->set('search', 'mee')->assertSee('Meera')->assertDontSee('Ravi')
        ->set('search', '%')->assertSee('Nobody found');
});

test('long chats load the latest messages first', function () {
    $chat = chatAs($this->asha, $this->ravi)->call('sendMessage', 'Oldest one');
    $conversation = Conversation::sole();
    foreach (range(1, 50) as $i) {
        $conversation->messages()->create(['sender_type' => User::class, 'sender_id' => $this->ravi->id, 'body' => "Note $i", 'type' => 'text']);
    }
    $chat->call('refreshChat')->assertDontSee('Oldest one')->assertSee('Show earlier')
        ->call('loadEarlier')->assertSee('Oldest one')->assertDontSee('Show earlier');
});
