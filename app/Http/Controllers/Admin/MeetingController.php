<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\MeetingRequest;
use App\Models\Call;
use App\Models\User;
use App\Services\CallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeetingController extends \App\Foundation\Controller
{
    public function __construct(protected CallService $service) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $meetings = Call::where('kind', 'meeting')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with(['host', 'participants.user'])
            ->latest('scheduled_at')
            ->limit(100)
            ->get();

        [$past, $upcoming] = $meetings->partition(fn (Call $meeting) => $meeting->isOver());

        return view('admin.meetings.index', [
            'upcoming' => $upcoming->sortBy('scheduled_at'),
            'past' => $past->take(20),
            'users' => User::where('status', true)->whereKeyNot($user->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(MeetingRequest $request): RedirectResponse
    {
        $this->service->scheduleMeeting($request->user(), $request->validated());
        $this->flashToast('success', 'Meeting arranged. Everyone invited has been notified.');

        return redirect()->route('admin.meetings.index');
    }

    public function destroy(Request $request, Call $meeting): RedirectResponse
    {
        abort_unless($meeting->isMeeting() && $meeting->host_id === $request->user()->id, 404);

        $this->service->closeMeeting($meeting);
        $this->flashToast('success', $meeting->status === 'cancelled' ? 'Meeting cancelled.' : 'Meeting ended.');

        return redirect()->route('admin.meetings.index');
    }
}
