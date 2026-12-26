<?php

namespace App\Http\Controllers\Admin;

use App\Models\Call;
use App\Models\User;
use App\Services\CallService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CallController extends \App\Foundation\Controller
{
    public function __construct(protected CallService $service) {}

    /**
     * Polled by every admin page: is anyone calling me, or is a meeting about to start?
     */
    public function incoming(Request $request): JsonResponse
    {
        $call = $this->service->incomingFor($request->user());
        $meeting = $this->service->meetingReminderFor($request->user());

        return response()->json([
            'call' => $call ? [
                'id' => $call->uuid,
                'type' => $call->type,
                'from' => $call->host->name,
                'room_url' => route('admin.calls.room', $call),
                'decline_url' => route('admin.calls.decline', $call),
            ] : null,
            'meeting' => $meeting ? [
                'id' => $meeting->uuid,
                'started' => $meeting->status === 'active',
                'close_url' => route('admin.calls.decline', $meeting),
                'title' => $meeting->title,
                'starts_at' => $meeting->scheduled_at->toIso8601String(),
                'room_url' => route('admin.calls.room', $meeting),
            ] : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', 'in:voice,video'],
        ]);

        $call = $this->service->start($request->user(), User::findOrFail($data['user_id']), $data['type']);

        return response()->json(['room_url' => route('admin.calls.room', $call)]);
    }

    public function room(Request $request, Call $call): View|RedirectResponse
    {
        $this->ensureParticipant($request, $call);

        $back = $call->isMeeting() ? 'admin.meetings.index' : 'admin.chat';

        if ($call->isOver()) {
            $this->flashToast('error', $call->isMeeting() ? 'This meeting is over.' : 'This call has ended.');

            return redirect()->route($back);
        }

        if ($call->isMeeting() && now()->lt($call->opensAt())) {
            $this->flashToast('error', 'You can join '.config('calls.join_early_minutes').' minutes before the meeting starts.');

            return redirect()->route($back);
        }

        $iceServers = [['urls' => config('calls.stun_url')]];

        if (config('calls.turn_url')) {
            $iceServers[] = [
                'urls' => array_map('trim', explode(',', config('calls.turn_url'))),
                'username' => config('calls.turn_username'),
                'credential' => config('calls.turn_credential'),
            ];
        }

        $title = $call->isMeeting()
            ? $call->title
            : $call->participants()->with('user')->where('user_id', '!=', $request->user()->id)->first()?->user->name;

        return view('admin.calls.room', compact('call', 'title', 'iceServers', 'back'));
    }

    public function sync(Request $request, Call $call): JsonResponse
    {
        $this->ensureParticipant($request, $call);

        $data = $request->validate([
            'session' => ['required', 'string', 'max:40'],
            'join' => ['boolean'],
            'after' => ['integer'],
            'signals' => ['array', 'max:200'],
            'signals.*.to' => ['required', 'integer'],
            'signals.*.to_session' => ['required', 'string', 'max:40'],
            'signals.*.type' => ['required', 'in:offer,answer,ice'],
            'signals.*.data' => ['required', 'string', 'max:100000'],
        ]);

        if ($call->isMeeting() && now()->lt($call->opensAt())) {
            abort(403);
        }

        return response()->json($this->service->sync($call, $request->user(), $data));
    }

    public function leave(Request $request, Call $call): Response
    {
        $this->ensureParticipant($request, $call);
        $this->service->leave($call, $request->user(), (string) $request->input('session'));

        return response()->noContent();
    }

    public function decline(Request $request, Call $call): Response
    {
        $this->ensureParticipant($request, $call);
        $this->service->decline($call, $request->user());

        return response()->noContent();
    }

    protected function ensureParticipant(Request $request, Call $call): void
    {
        abort_unless($call->participants()->where('user_id', $request->user()->id)->exists(), 404);
    }
}
