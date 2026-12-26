<script src="{{ asset('assets/theme/calls.js') . '?v=' . @filemtime(public_path('assets/theme/calls.js')) }}"></script>
<script>
    $(document).ready(() => CallCenter.init({
        incomingUrl: @js(route('admin.calls.incoming')),
        startUrl: @js(route('admin.calls.store')),
        interval: 4000,
    }));
</script>
