@use(Diglactic\Breadcrumbs\Breadcrumbs)

@extends('admin.layouts.app', [
    'breadcrumbs' => Breadcrumbs::render('admin.meetings.index'),
    'pageTitle' => 'Meetings',
])

@include('admin.layouts.components.select2')

@push('script')
    <script>
        // Times are stored once and shown in each person's own time zone
        document.querySelectorAll('time[datetime]').forEach((el) => {
            el.textContent = new Date(el.dateTime).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
        });

        // The Join button appears by itself when the meeting opens
        document.querySelectorAll('[data-opens-in]').forEach((el) => {
            const show = () => {
                el.querySelector('a').hidden = false;
                el.querySelector('span').hidden = true;
            };
            const wait = el.dataset.opensIn * 1000;
            if (wait < 2 ** 31) setTimeout(show, wait);
        });

        const form = document.getElementById('meeting-form');
        const pad = (n) => String(n).padStart(2, '0');
        const toLocalInput = (d) =>
            `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        const old = form.elements.scheduled_at.value;

        form.elements.local_time.min = toLocalInput(new Date());
        form.elements.local_time.value = toLocalInput(old ? new Date(old) : new Date(Date.now() + 30 * 60000));
        form.addEventListener('submit', () => {
            const value = form.elements.local_time.value;
            form.elements.scheduled_at.value = value ? new Date(value).toISOString() : '';
        });
    </script>
@endpush

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <form class="card" method="POST" action="{{ route('admin.meetings.store') }}" id="meeting-form">
                @csrf
                <div class="card-header">
                    <h3 class="card-title">Arrange a meeting</h3>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            @foreach (array_unique($errors->all()) as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label required" for="title">Title</label>
                        <input class="form-control" id="title" name="title" maxlength="150" required value="{{ old('title') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="participants">People</label>
                        <select class="form-select select2" id="participants" name="participants[]" multiple required>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(in_array($user->id, old('participants', [])))>{{ $user->name }}</option>
                            @endforeach
                        </select>
                        <small class="form-hint">Up to {{ config('calls.max_meeting_participants') }} people, including you.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="local_time">Date and time</label>
                        <input class="form-control" type="datetime-local" id="local_time" name="local_time" required>
                        <input type="hidden" name="scheduled_at" value="{{ old('scheduled_at') }}">
                    </div>
                    <div class="row">
                        <div class="col">
                            <label class="form-label" for="duration_minutes">Length</label>
                            <select class="form-select" id="duration_minutes" name="duration_minutes">
                                @foreach ([15 => '15 minutes', 30 => '30 minutes', 45 => '45 minutes', 60 => '1 hour', 120 => '2 hours'] as $minutes => $label)
                                    <option value="{{ $minutes }}" @selected(old('duration_minutes', 30) == $minutes)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label" for="type">Type</label>
                            <select class="form-select" id="type" name="type">
                                <option value="video">Video</option>
                                <option value="voice" @selected(old('type') === 'voice')>Voice</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button class="btn btn-primary">Arrange meeting</button>
                </div>
            </form>
        </div>
        <div class="col-lg-8">
            @foreach (['Upcoming' => $upcoming, 'Past' => $past] as $heading => $meetings)
                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">{{ $heading }}</h3>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse ($meetings as $meeting)
                            <div class="list-group-item">
                                <div class="row align-items-center g-2">
                                    <div class="col">
                                        <div class="fw-bold">
                                            <i class="ti {{ $meeting->type === 'video' ? 'ti-video' : 'ti-phone' }} me-1"></i>
                                            {{ $meeting->title }}
                                            @if ($meeting->status === 'cancelled')
                                                <span class="badge bg-red-lt ms-1">Cancelled</span>
                                            @endif
                                        </div>
                                        <div class="text-secondary">
                                            <time datetime="{{ $meeting->scheduled_at->toIso8601String() }}"></time>,
                                            {{ $meeting->duration_minutes }} minutes, arranged by
                                            {{ $meeting->host_id === auth()->id() ? 'you' : $meeting->host->name }}
                                        </div>
                                        <div class="text-secondary">{{ $meeting->participants->map(fn ($p) => $p->user->name)->join(', ') }}</div>
                                    </div>
                                    @if ($heading === 'Upcoming')
                                        <div class="col-auto d-flex gap-2">
                                            @if ($meeting->host_id === auth()->id())
                                                @php $action = $meeting->status === 'active' ? 'End for everyone' : 'Cancel meeting' @endphp
                                                <form method="POST" action="{{ route('admin.meetings.destroy', $meeting) }}"
                                                    onsubmit="return confirm('{{ $action }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-outline-danger">{{ $action }}</button>
                                                </form>
                                            @endif
                                            @php $opensIn = max(0, (int) ceil(now()->diffInSeconds($meeting->opensAt(), false))) @endphp
                                            <div class="align-self-center" data-opens-in="{{ $opensIn }}">
                                                <a class="btn btn-primary" href="{{ route('admin.calls.room', $meeting) }}" target="_blank" @if ($opensIn) hidden @endif>Join</a>
                                                <span class="text-secondary" @if (! $opensIn) hidden @endif>
                                                    Join opens {{ config('calls.join_early_minutes') }} minutes before
                                                </span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">
                                {{ $heading === 'Upcoming' ? 'No meetings arranged. Use the form to arrange one.' : 'No past meetings.' }}
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
