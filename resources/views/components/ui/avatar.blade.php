@props([
    'src' => null,
    'name' => '',
    'size' => 'md',
])
@php
    $sizes = [
        'xs' => 'h-7 w-7 text-[10px]',
        'sm' => 'h-9 w-9 text-xs',
        'md' => 'h-11 w-11 text-sm',
        'lg' => 'h-14 w-14 text-base',
        'xl' => 'h-16 w-16 text-lg',
    ];
    $dim = $sizes[$size] ?? $sizes['md'];
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    $initials = $initials !== '' ? $initials : '?';
@endphp
<span class="relative inline-flex shrink-0">
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" class="rounded-full object-cover {{ $dim }}" />
    @else
        <span class="flex items-center justify-center rounded-full bg-brand-500 font-bold text-white {{ $dim }}">{{ $initials }}</span>
    @endif
</span>
