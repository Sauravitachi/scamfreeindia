<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title>{{ $title }} | {{ config('settings.brand_name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css" />
    <link rel="icon" href="{{ asset('assets/theme/img/favicon.ico') }}" type="image/x-icon">
    <style>
        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
        body { margin: 0; height: 100dvh; display: flex; flex-direction: column; background: #182433; color: #f6f8fb; font-family: Inter, -apple-system, "Segoe UI", Roboto, sans-serif; }
        header { padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        h1 { font-size: 18px; font-weight: 600; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        #status { color: #b5c1d2; font-variant-numeric: tabular-nums; }
        .notice { margin: 0 24px 12px; padding: 12px 16px; border-radius: 8px; background: #fff3cd; color: #5c4400; border: 0; font: inherit; text-align: left; }
        #tiles { flex: 1; min-height: 0; display: grid; gap: 12px; padding: 0 24px; grid-template-columns: 1fr; grid-auto-rows: minmax(0, 1fr); }
        #tiles[data-count="2"], #tiles[data-count="3"], #tiles[data-count="4"] { grid-template-columns: 1fr 1fr; }
        #tiles[data-count="5"], #tiles[data-count="6"], #tiles[data-count="7"], #tiles[data-count="8"] { grid-template-columns: repeat(3, 1fr); }
        .tile { position: relative; background: #0f1a27; border-radius: 12px; overflow: hidden; display: flex; align-items: center; justify-content: center; min-height: 0; }
        .tile video { width: 100%; height: 100%; object-fit: contain; }
        .initial { position: absolute; width: 96px; height: 96px; border-radius: 50%; background: #0054a6; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: 600; }
        .name { position: absolute; left: 12px; bottom: 12px; background: rgba(15, 26, 39, .8); padding: 4px 10px; border-radius: 6px; font-size: 14px; }
        #controls { display: flex; justify-content: center; gap: 16px; padding: 20px; }
        #controls button { width: 56px; height: 56px; border-radius: 50%; border: 0; background: #33445a; color: #fff; font-size: 24px; cursor: pointer; }
        #controls button:hover { background: #42566f; }
        #controls button:focus-visible { outline: 3px solid #4299e1; outline-offset: 2px; }
        #controls button:disabled { opacity: .4; cursor: not-allowed; }
        #controls button.off { background: #f6f8fb; color: #182433; }
        #controls button.on { background: #0054a6; }
        #controls #hangup { background: #d63939; }
        #ending { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 24px; font-size: 22px; padding: 24px; text-align: center; }
        #ending a { background: #0054a6; color: #fff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-size: 16px; }
        @media (max-width: 640px) and (orientation: portrait) {
            #tiles { padding: 0 12px; }
            #tiles[data-count="2"], #tiles[data-count="3"] { grid-template-columns: 1fr; }
            #tiles[data-count="5"], #tiles[data-count="6"], #tiles[data-count="7"], #tiles[data-count="8"] { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>

<body>
    <header>
        <h1>{{ $title }}</h1>
        <div id="status" role="status"></div>
    </header>
    <div id="warning" class="notice" hidden></div>
    <div id="network" class="notice" hidden>This network is blocking the direct connection. Try another network, or ask your administrator to set up a TURN server.</div>
    <button id="sound" class="notice" hidden>Click here to turn on sound</button>
    <main id="tiles"></main>
    <div id="controls" hidden>
        <button id="mic" data-icon="ti-microphone" title="Mute" aria-label="Mute"><i class="ti ti-microphone"></i></button>
        <button id="camera" data-icon="ti-video" title="Turn camera off" aria-label="Turn camera off"><i class="ti ti-video"></i></button>
        <button id="share" title="Share screen" aria-label="Share screen"><i class="ti ti-screen-share"></i></button>
        <button id="hangup" title="Leave" aria-label="Leave"><i class="ti ti-phone-off"></i></button>
    </div>
    <div id="ending" hidden>
        <div id="ending-text"></div>
        <a href="{{ route($back) }}">Back to {{ $call->isMeeting() ? 'meetings' : 'chat' }}</a>
    </div>
    <audio id="ringtone" src="{{ asset('assets/theme/sounds/notification.mp3') }}" preload="auto"></audio>
    <script>
        window.CALL_ROOM = {{ Js::from([
            'type' => $call->type,
            'isMeeting' => $call->isMeeting(),
            'userId' => auth()->id(),
            'userName' => auth()->user()->name,
            'token' => csrf_token(),
            'iceServers' => $iceServers,
            'syncUrl' => route('admin.calls.sync', $call),
            'leaveUrl' => route('admin.calls.leave', $call),
        ]) }};
    </script>
    <script src="{{ asset('assets/theme/call-room.js') . '?v=' . @filemtime(public_path('assets/theme/call-room.js')) }}"></script>
</body>

</html>
