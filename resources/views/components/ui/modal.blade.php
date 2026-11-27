@props([
    'show' => 'false',
    'close' => '',
    'title' => '',
    'subtitle' => null,
    'size' => 'md',
])
{{-- $show/$close são expressões Alpine; $title/$subtitle também (ex.: "$t('x')"). --}}
@php
    $sizes = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-2xl', 'xl' => 'max-w-4xl'];
    $max = $sizes[$size] ?? $sizes['md'];
@endphp
<div x-show="{{ $show }}" x-cloak
    class="fixed inset-0 z-[80] flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm"
    @click.self="{{ $close }}" @keydown.escape.window="{{ $close }}">
    <div class="surface-card relative w-full {{ $max }} overflow-hidden rounded-2xl border shadow-theme-xl">
        <header class="flex items-center justify-between border-b border-themed px-5 py-4">
            <div>
                <h3 class="text-base font-semibold text-heading" x-text="{{ $title }}"></h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-muted" x-text="{{ $subtitle }}"></p>
                @endif
            </div>
            <button type="button" :aria-label="$t('common.close')" @click="{{ $close }}"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                <x-icon name="x" :size="20" />
            </button>
        </header>
        <div class="max-h-[70vh] overflow-y-auto px-5 py-5">{{ $slot }}</div>
        @isset($footer)
            <footer class="flex items-center justify-end gap-2 border-t border-themed px-5 py-3">{{ $footer }}</footer>
        @endisset
    </div>
</div>
