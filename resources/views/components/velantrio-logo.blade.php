@props([
    'variant' => 'light', // 'light' (for dark backgrounds) | 'dark' (for light backgrounds) | 'mark'
    'size' => 'md',       // 'sm' | 'md' | 'lg'
    'subtitle' => null,
])

@php
    $dims = match ($size) {
        'sm' => 28,
        'lg' => 44,
        default => 34,
    };
    $textColor = $variant === 'light' ? '#ffffff' : '#0f172a';
    $subColor = $variant === 'light' ? 'rgba(148, 163, 184, 0.92)' : '#64748b';
    $fontSize = match ($size) {
        'sm' => '0.95rem',
        'lg' => '1.5rem',
        default => '1.125rem',
    };
    $gradId = 'vtHexGrad-' . $variant . '-' . $size . '-' . uniqid();
@endphp

<span {{ $attributes->merge(['class' => 'vt-brand-lockup d-inline-flex align-items-center gap-2 text-decoration-none']) }}>
    <svg width="{{ $dims }}" height="{{ $dims }}" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" class="flex-shrink-0">
        <defs>
            <linearGradient id="{{ $gradId }}" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#4f46e5" />
                <stop offset="55%" stop-color="#2563eb" />
                <stop offset="100%" stop-color="#06b6d4" />
            </linearGradient>
        </defs>
        <path d="M20 2L35.588 11V29L20 38L4.412 29V11L20 2Z" fill="url(#{{ $gradId }})" />
        <path d="M20 4.5L33.423 12.25V27.75L20 35.5L6.577 27.75V12.25L20 4.5Z" stroke="rgba(255,255,255,0.28)" stroke-width="1" fill="none" />
        <path d="M12.5 14L20 27.5L27.5 14H24L20 21.4L16 14H12.5Z" fill="#ffffff" />
        <circle cx="20" cy="11.5" r="2" fill="#67e8f9" />
    </svg>
    @if ($variant !== 'mark')
        <span class="d-flex flex-column lh-1">
            <span style="font-weight: 700; font-size: {{ $fontSize }}; letter-spacing: -0.025em; color: {{ $textColor }};">
                Velantrio<span style="color: #06b6d4;">.</span>
            </span>
            @if ($subtitle)
                <span style="font-size: 0.67rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: {{ $subColor }}; margin-top: 3px;">
                    {{ $subtitle }}
                </span>
            @endif
        </span>
    @endif
</span>
