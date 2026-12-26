<?php

namespace App\Services;

use App\Models\Call;
use App\Models\CallParticipant;
use App\Models\CallSignal;
use App\Models\User;
use App\Notifications\MeetingNotification;
use App\Notifications\MissedCallNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CallService extends Service
{
    /**
     * Ring another user. If that user is already ringing the caller, their call is returned instead.
     */
    public function start(User $caller, User $callee, string $type): Call
    {
        if ($caller->is($callee)) {
            $this->fail('You cannot call yourself.');
        }

        if (! $callee->status) {
            $this->fail("{$callee->name}'s account is switched off.");
        }

        $this->expireRinging();

        $ringing = Call::where('status', 'ringing')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $callee->id))
            ->with('participants')
            ->latest('id')
            ->first();

        if ($ringing) {
            if ($ringing->participants->contains('user_id', $caller->id)) {
                return $ringing;
            }

            $this->fail("{$callee->name} is on another call.");
        }

        $busy = CallParticipant::online()
            ->where('user_id', $callee->id)
            ->whereHas('call', fn ($q) => $q->whereNotIn('status', Call::OVER))
            ->exists();

        if ($busy) {
            $this->fail("{$callee->name} is on another call.");
        }

        return DB::transaction(function () use ($caller, $callee, $type) {
            $call = Call::create(['kind' => 'call', 'type' => $type, 'status' => 'ringing', 'host_id' => $caller->id]);
            $call->participants()->createMany([['user_id' => $caller->id], ['user_id' => $callee->id]]);

            return $call;
        });
    }

    public function incomingFor(User $user): ?Call
    {
        $this->expireRinging();

        return Call::where('status', 'ringing')
            ->where('host_id', '!=', $user->id)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with('host')
            ->latest('id')
            ->first();
    }

    /**
     * A meeting this person can join now: it is about to start, or someone is already in it.
     * Returned until they join or close the popup, so changing page does not lose it.
     */
    public function meetingReminderFor(User $user): ?Call
    {
        return Call::where('kind', 'meeting')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id)->whereNull('reminded_at')->whereNull('joined_at'))
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q
                    ->whereIn('status', ['scheduled', 'active'])
                    ->whereBetween('scheduled_at', [now()->subMinutes(15), now()->addMinutes(5)]))
                ->orWhere(fn ($q) => $q->where('status', 'active')->whereHas('participants', fn ($q) => $q->online())))
            ->orderBy('scheduled_at')
            ->get()
            ->first(fn (Call $meeting) => ! $meeting->isOver());
    }

    /**
     * Refuses a call, or closes the popup for a meeting (which can still be joined from the Meetings page).
     */
    public function decline(Call $call, User $user): void
    {
        if ($call->isMeeting()) {
            $call->participants()->where('user_id', $user->id)->update(['reminded_at' => now()]);
        } elseif ($call->host_id !== $user->id) {
            $this->finish($call, 'declined', 'ringing');
        }
    }

    /**
     * Called every few seconds by each browser in the call: records that it is still there,
     * passes on its connection details, and returns the details other browsers sent to it.
     */
    public function sync(Call $call, User $user, array $input): array
    {
        $this->expireRinging();
        $call->refresh();

        if ($call->isOver()) {
            return ['status' => in_array($call->status, Call::OVER) ? $call->status : 'ended'];
        }

        $me = $call->participants()->where('user_id', $user->id)->firstOrFail();
        $session = $input['session'];

        if ($me->session !== $session) {
            // The same person opened the call in another tab, so this tab must stop
            if (! ($input['join'] ?? false)) {
                return ['status' => 'replaced'];
            }

            $call->signals()->where('to_user_id', $user->id)->delete();
        }

        $me->update([
            'session' => $session,
            'joined_at' => $me->joined_at ?? now(),
            'last_seen_at' => now(),
            'left_at' => null,
        ]);

        if ($call->status === 'scheduled' || ($call->status === 'ringing' && $call->host_id !== $user->id)) {
            Call::whereKey($call->id)->where('status', $call->status)->update(['status' => 'active', 'started_at' => now()]);
            $call->refresh();
        }

        $others = $call->participants()->with('user')->where('user_id', '!=', $user->id)->get()->keyBy('user_id');

        foreach ($input['signals'] ?? [] as $signal) {
            if ($others->has($signal['to'])) {
                $call->signals()->create([
                    'from_user_id' => $user->id,
                    'to_user_id' => $signal['to'],
                    'from_session' => $session,
                    'to_session' => $signal['to_session'],
                    'type' => $signal['type'],
                    'data' => $signal['data'],
                ]);
            }
        }

        $online = $others->filter(fn (CallParticipant $p) => $p->session
            && ! $p->left_at
            && $p->last_seen_at?->gt(now()->subSeconds(CallParticipant::ONLINE_SECONDS)));

        // In a one-to-one call, the call is over when the other person's browser disappears
        if (! $call->isMeeting() && $call->status === 'active' && $online->isEmpty() && $others->every(fn ($p) => $p->joined_at !== null)) {
            $this->finish($call, 'ended', 'active');

            return ['status' => 'ended'];
        }

        $after = (int) ($input['after'] ?? 0);
        $mine = $call->signals()->where('to_user_id', $user->id);
        (clone $mine)->where('id', '<=', $after)->delete();

        return [
            'status' => $call->status,
            'peers' => $online->map(fn (CallParticipant $p) => [
                'id' => $p->user_id,
                'name' => $p->user->name,
                'session' => $p->session,
            ])->values(),
            'signals' => $mine->where('id', '>', $after)->where('to_session', $session)->orderBy('id')->get()
                ->map(fn (CallSignal $s) => [
                    'id' => $s->id,
                    'from' => $s->from_user_id,
                    'from_session' => $s->from_session,
                    'type' => $s->type,
                    'data' => $s->data,
                ]),
        ];
    }

    public function leave(Call $call, User $user, string $session): void
    {
        $left = $call->participants()->where('user_id', $user->id)->where('session', $session)->update(['left_at' => now()]);

        if (! $left || $call->isMeeting()) {
            return;
        }

        if ($call->host_id === $user->id && $this->finish($call, 'cancelled', 'ringing')) {
            $this->notifyMissed($call);

            return;
        }

        $this->finish($call, 'ended', 'active');
    }

    /**
     * @param  array{title: string, type: string, scheduled_at: string, duration_minutes: int, participants: array<int>}  $data
     */
    public function scheduleMeeting(User $host, array $data): Call
    {
        $guests = User::whereIn('id', $data['participants'])->whereKeyNot($host->id)->get();

        $meeting = DB::transaction(function () use ($host, $data, $guests) {
            $meeting = Call::create([
                'kind' => 'meeting',
                'type' => $data['type'],
                'status' => 'scheduled',
                'title' => $data['title'],
                'host_id' => $host->id,
                // The app changes PHP's time zone at startup, so config('app.timezone') is not what dates are saved in
                'scheduled_at' => Carbon::parse($data['scheduled_at'])->setTimezone(date_default_timezone_get()),
                'duration_minutes' => $data['duration_minutes'],
            ]);

            $meeting->participants()->createMany(
                $guests->push($host)->map(fn (User $user) => ['user_id' => $user->id])
            );

            return $meeting;
        });

        Notification::send($guests->reject(fn (User $user) => $user->is($host)), new MeetingNotification($meeting));

        return $meeting;
    }

    /**
     * The host cancels a meeting that has not started, or ends one that is running.
     */
    public function closeMeeting(Call $meeting): void
    {
        if ($this->finish($meeting, 'cancelled', 'scheduled')) {
            $guests = $meeting->participants()->with('user')->where('user_id', '!=', $meeting->host_id)->get()->pluck('user');
            Notification::send($guests, new MeetingNotification($meeting, cancelled: true));

            return;
        }

        $this->finish($meeting, 'ended', 'active');
    }

    protected function expireRinging(): void
    {
        $calls = Call::where('status', 'ringing')
            ->where('created_at', '<', now()->subSeconds(config('calls.ring_seconds')))
            ->get();

        foreach ($calls as $call) {
            if ($this->finish($call, 'missed', 'ringing')) {
                $this->notifyMissed($call);
            }
        }
    }

    /**
     * Changes the status only if nobody else changed it first, so notifications go out once.
     */
    protected function finish(Call $call, string $status, string $from): bool
    {
        $changed = Call::whereKey($call->id)->where('status', $from)->update(['status' => $status, 'ended_at' => now()]) > 0;

        if ($changed) {
            $call->refresh();
            $call->signals()->delete();
        }

        return $changed;
    }

    protected function notifyMissed(Call $call): void
    {
        $users = $call->participants()->with('user')->where('user_id', '!=', $call->host_id)->get()->pluck('user');
        Notification::send($users, new MissedCallNotification($call));
    }

    protected function fail(string $message): never
    {
        throw ValidationException::withMessages(['call' => $message]);
    }
}
