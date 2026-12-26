@extends('admin.layouts.app', [
    'pageTitle' => 'Chat Window',
])

@push('style')
    <link rel="stylesheet" href="{{ asset('assets/theme/chat.css') . '?v=' . @filemtime(public_path('assets/theme/chat.css')) }}">
@endpush

@push('script')
    <script src="{{ asset('assets/theme/chat.js') . '?v=' . @filemtime(public_path('assets/theme/chat.js')) }}"></script>
@endpush

@section('content')
    <livewire:chat-window />
@endsection
