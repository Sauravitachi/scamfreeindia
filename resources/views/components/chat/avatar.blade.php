@props(['user'])

{{-- The initial sits under the photo, so it shows when there is no photo or the file is missing --}}
<span {{ $attributes->class(['chat-avatar', 'online' => $user->isLoggedIn()]) }} style="--hue: {{ ($user->id * 67) % 360 }}" aria-hidden="true">
    {{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}
    @if ($user->avatar)
        {{-- Lazy and ignored on refresh, or a missing photo would be requested again every few seconds --}}
        <span wire:ignore wire:key="photo-{{ $user->id }}"><img src="{{ $user->profile_avatar }}" alt="" loading="lazy" onerror="this.remove()"></span>
    @endif
</span>
