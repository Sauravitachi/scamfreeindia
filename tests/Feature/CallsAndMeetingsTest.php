<?php

use App\Livewire\ChatWindow;
use App\Models\Call;
use App\Models\User;
use App\Notifications\MeetingNotification;
use App\Notifications\MissedCallNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $role = Role::create(['name' => 'Staff']);
    // The menu checks every permission, so all of them must exist
    foreach (App\Constants\Permission::cases() as $permission) {
        Permission::findOrCreate($permission->value);
    }
    $role->givePermissionTo('admin_panel');

    [$this->asha, $this->ravi, $this->meera] = collect(['Asha', 'Ravi', 'Meera'])->map(function ($name) use ($role) {
        $user = User::factory()->create(['name' => $name, 'username' => strtolower($name), 'phone_number' => fake()->unique()->numerify('98########'), 'status' => true]);
        $user->assignRole($role);

        return $user;
    })->all();
});

function startCall($test, User $from, User $to, string $type = 'video')
{
    return $test->actingAs($from)->postJson(route('admin.calls.store'), ['user_id' => $to->id, 'type' => $type]);
}

function syncCall($test, User $user, Call $call, string $session, array $extra = [])
{
    return $test->actingAs($user)->postJson(route('admin.calls.sync', $call), ['session' => $session, 'join' => true, ...$extra]);
}

function meetingData(array $participants, array $extra = []): array
{
    return [
        'title' => 'Case review',
        'type' => 'video',
        'scheduled_at' => now()->addHour()->toIso8601String(),
        'duration_minutes' => 30,
        'participants' => array_map(fn (User $user) => $user->id, $participants),
        ...$extra,
    ];
}

test('a voice call rings only the person called and connects when answered', function () {
    startCall($this, $this->asha, $this->ravi, 'voice')->assertOk();
    $call = Call::sole();

    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('call.from', 'Asha')->assertJsonPath('call.type', 'voice');
    $this->actingAs($this->asha)->getJson(route('admin.calls.incoming'))->assertJsonPath('call', null);
    $this->actingAs($this->meera)->getJson(route('admin.calls.incoming'))->assertJsonPath('call', null);

    syncCall($this, $this->asha, $call, 'tab-a')->assertJsonPath('status', 'ringing');
    syncCall($this, $this->ravi, $call, 'tab-r')->assertJsonPath('status', 'active')->assertJsonPath('peers.0.name', 'Asha');
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('call', null);
});

test('connection details reach only the tab they were sent to, once', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    syncCall($this, $this->asha, $call, 'tab-a');
    syncCall($this, $this->ravi, $call, 'tab-r');

    syncCall($this, $this->asha, $call, 'tab-a', ['signals' => [
        ['to' => $this->ravi->id, 'to_session' => 'tab-r', 'type' => 'offer', 'data' => 'hello'],
        ['to' => $this->ravi->id, 'to_session' => 'old-tab', 'type' => 'offer', 'data' => 'stale'],
        ['to' => $this->meera->id, 'to_session' => 'x', 'type' => 'offer', 'data' => 'outsider'],
    ]]);

    $signals = syncCall($this, $this->ravi, $call, 'tab-r')->assertJsonCount(1, 'signals')->assertJsonPath('signals.0.data', 'hello')->json('signals');
    syncCall($this, $this->ravi, $call, 'tab-r', ['after' => $signals[0]['id']])->assertJsonCount(0, 'signals');
    expect($call->signals()->where('to_user_id', $this->meera->id)->exists())->toBeFalse();
});

test('declining and hanging up end the call for both people', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    syncCall($this, $this->asha, $call, 'tab-a');
    $this->actingAs($this->ravi)->postJson(route('admin.calls.decline', $call))->assertNoContent();
    syncCall($this, $this->asha, $call, 'tab-a')->assertExactJson(['status' => 'declined']);

    startCall($this, $this->asha, $this->ravi)->assertOk();
    $call = Call::latest('id')->first();
    syncCall($this, $this->asha, $call, 'tab-a');
    syncCall($this, $this->ravi, $call, 'tab-r');
    $this->actingAs($this->ravi)->post(route('admin.calls.leave', $call), ['session' => 'tab-r'])->assertNoContent();
    syncCall($this, $this->asha, $call, 'tab-a')->assertExactJson(['status' => 'ended']);
});

test('people can call back straight after a call, but not during one', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    syncCall($this, $this->asha, $call, 'tab-a');
    syncCall($this, $this->ravi, $call, 'tab-r');
    startCall($this, $this->meera, $this->ravi)->assertUnprocessable();

    $this->actingAs($this->asha)->post(route('admin.calls.leave', $call), ['session' => 'tab-a']);
    startCall($this, $this->asha, $this->ravi)->assertOk();
});

test('an unanswered or cancelled call notifies the person called once', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    $this->travel(50)->seconds();
    syncCall($this, $this->asha, $call, 'tab-a')->assertExactJson(['status' => 'missed']);
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('call', null);
    expect($this->ravi->notifications()->where('type', MissedCallNotification::class)->count())->toBe(1);

    startCall($this, $this->asha, $this->ravi);
    $call = Call::latest('id')->first();
    syncCall($this, $this->asha, $call, 'tab-a');
    $this->actingAs($this->asha)->post(route('admin.calls.leave', $call), ['session' => 'tab-a']);
    expect($call->refresh()->status)->toBe('cancelled')
        ->and($this->ravi->notifications()->where('type', MissedCallNotification::class)->count())->toBe(2);
});

test('the call ends when the other browser disappears', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    syncCall($this, $this->asha, $call, 'tab-a');
    syncCall($this, $this->ravi, $call, 'tab-r');
    $this->travel(30)->seconds();
    syncCall($this, $this->asha, $call, 'tab-a')->assertExactJson(['status' => 'ended']);
});

test('opening the call in a second tab stops the first tab', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    syncCall($this, $this->asha, $call, 'one');
    syncCall($this, $this->asha, $call, 'two');
    syncCall($this, $this->asha, $call, 'one', ['join' => false])->assertExactJson(['status' => 'replaced']);
    $this->actingAs($this->asha)->post(route('admin.calls.leave', $call), ['session' => 'one']);
    expect($call->refresh()->status)->toBe('ringing');
});

test('busy, inactive and self calls are refused, and two people calling each other meet', function () {
    startCall($this, $this->asha, $this->asha)->assertUnprocessable();
    startCall($this, $this->asha, $this->ravi)->assertOk();
    startCall($this, $this->meera, $this->ravi)->assertUnprocessable()->assertJsonPath('message', 'Ravi is on another call.');
    startCall($this, $this->ravi, $this->asha)->assertOk();
    expect(Call::count())->toBe(1);

    $this->meera->update(['status' => false]);
    startCall($this, $this->ravi, $this->meera)->assertUnprocessable();
});

test('outsiders cannot open, join, decline or cancel', function () {
    startCall($this, $this->asha, $this->ravi);
    $call = Call::sole();
    $this->actingAs($this->meera)->get(route('admin.calls.room', $call))->assertNotFound();
    syncCall($this, $this->meera, $call, 'x')->assertNotFound();
    $this->actingAs($this->meera)->postJson(route('admin.calls.decline', $call))->assertNotFound();
    expect($call->refresh()->status)->toBe('ringing');

    $this->actingAs($this->asha)->post(route('admin.meetings.store'), meetingData([$this->ravi]))->assertSessionHasNoErrors();
    $meeting = Call::where('kind', 'meeting')->sole();
    $this->actingAs($this->ravi)->delete(route('admin.meetings.destroy', $meeting))->assertNotFound();
});

test('the call page opens for people in the call', function () {
    startCall($this, $this->asha, $this->ravi);
    $this->actingAs($this->ravi)->get(route('admin.calls.room', Call::sole()))->assertOk()->assertSee('Asha');
});

test('a meeting is arranged, notified, reminded and opens on time', function () {
    // 3:30 PM in India is 10:00 UTC
    $this->travelTo('2027-01-05 13:30:00');
    $this->actingAs($this->asha)->post(route('admin.meetings.store'), meetingData([$this->ravi, $this->meera], [
        'scheduled_at' => '2027-01-05T15:30:00+05:30',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.meetings.index'));

    $meeting = Call::sole();
    expect($meeting->scheduled_at->utc()->format('H:i'))->toBe('10:00')
        ->and($meeting->participants()->count())->toBe(3)
        ->and($this->ravi->notifications()->where('type', MeetingNotification::class)->sole()->data['message'])->toContain('03:30 PM')
        ->and($this->asha->notifications()->count())->toBe(0);

    $this->actingAs($this->ravi)->get(route('admin.meetings.index'))->assertOk()->assertSee('Case review')->assertDontSee('Cancel meeting');
    $this->actingAs($this->ravi)->get(route('admin.calls.room', $meeting))->assertRedirect(route('admin.meetings.index'));
    syncCall($this, $this->ravi, $meeting, 'early')->assertForbidden();

    $this->travelTo('2027-01-05 15:27:00');
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting.title', 'Case review');
    // Still offered after changing page, until the person closes it
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting.started', false);
    $this->actingAs($this->ravi)->post(route('admin.calls.decline', $meeting))->assertNoContent();
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting', null);
    expect($meeting->fresh()->status)->toBe('scheduled')
        ->and($this->ravi->notifications()->sole()->data['link'])->toBe(route('admin.calls.room', $meeting));
    $this->actingAs($this->ravi)->get(route('admin.calls.room', $meeting))->assertOk();

    syncCall($this, $this->ravi, $meeting, 'r')->assertJsonPath('status', 'active');
    syncCall($this, $this->meera, $meeting, 'm')->assertJsonCount(1, 'peers');
    $this->actingAs($this->ravi)->post(route('admin.calls.leave', $meeting), ['session' => 'r']);
    syncCall($this, $this->meera, $meeting, 'm')->assertJsonPath('status', 'active')->assertJsonCount(0, 'peers');

    $this->actingAs($this->asha)->delete(route('admin.meetings.destroy', $meeting));
    syncCall($this, $this->meera, $meeting, 'm')->assertExactJson(['status' => 'ended']);
});

test('cancelling a meeting notifies the guests', function () {
    $this->actingAs($this->asha)->post(route('admin.meetings.store'), meetingData([$this->ravi]));
    $this->actingAs($this->asha)->delete(route('admin.meetings.destroy', Call::sole()))->assertRedirect();
    expect(Call::sole()->status)->toBe('cancelled')
        ->and($this->ravi->notifications()->get()->pluck('data.title')->all())->toContain('Meeting cancelled');
});

test('invalid meetings are refused', function (array $change, string $field) {
    $this->actingAs($this->asha)->post(route('admin.meetings.store'), meetingData([$this->ravi], $change))->assertSessionHasErrors($field);
    expect(Call::count())->toBe(0);
})->with([
    'past time' => [['scheduled_at' => '2020-01-01T10:00:00Z'], 'scheduled_at'],
    'nobody invited' => [['participants' => []], 'participants'],
    'unknown person' => [['participants' => [99999]], 'participants.0'],
    'too many people' => [['participants' => range(1, 8)], 'participants'],
]);

test('checking for calls does not keep an idle user logged in', function () {
    $this->actingAs($this->asha)->withSession(['admin_access:last_activity_time' => time() - 7100])
        ->getJson(route('admin.calls.incoming'))->assertOk();
    expect(session('admin_access:last_activity_time'))->toBeLessThan(time() - 7000);
});

test('the chat window shows call buttons for the selected person', function () {
    $this->actingAs($this->asha);
    Livewire::test(ChatWindow::class)
        ->assertDontSee('CallCenter.start', false)
        ->call('selectUser', $this->ravi->id)
        ->assertSee("CallCenter.start({$this->ravi->id}, 'voice')", false)
        ->assertSee("CallCenter.start({$this->ravi->id}, 'video')", false);
});

test('a late guest is offered a running meeting only while someone is in it', function () {
    $this->travelTo('2027-01-05 13:30:00');
    $this->actingAs($this->asha)->post(route('admin.meetings.store'), meetingData([$this->ravi, $this->meera], [
        'scheduled_at' => now()->addMinutes(5)->toIso8601String(),
        'duration_minutes' => 60,
    ]))->assertSessionHasNoErrors();
    $meeting = Call::sole();

    $this->travel(40)->minutes();
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting', null);

    syncCall($this, $this->asha, $meeting, 'a')->assertJsonPath('status', 'active');
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting.started', true);

    syncCall($this, $this->ravi, $meeting, 'r')->assertJsonCount(1, 'peers');
    $this->actingAs($this->ravi)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting', null);

    $this->actingAs($this->asha)->delete(route('admin.meetings.destroy', $meeting));
    $this->actingAs($this->meera)->getJson(route('admin.calls.incoming'))->assertJsonPath('meeting', null);
});
