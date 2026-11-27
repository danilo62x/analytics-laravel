@props([
    'checked' => 'false',
    'onChange' => '',
    'size' => 'md',
])
{{-- $checked e $onChange são expressões Alpine (avaliadas no escopo do pai). --}}
@php
    $box = $size === 'sm' ? 'h-5 w-9' : 'h-6 w-11';
    $thumb = $size === 'sm' ? 'h-4 w-4' : 'h-5 w-5';
    $on = $size === 'sm' ? 'translate-x-4' : 'translate-x-5';
@endphp
<button type="button" role="switch" :aria-checked="{{ $checked }}" @click="{{ $onChange }}"
    {{ $attributes->merge(['class' => "relative inline-flex shrink-0 items-center rounded-full transition $box"]) }}
    :class="({{ $checked }}) ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'">
    <span class="inline-block transform rounded-full bg-white shadow-theme-xs transition {{ $thumb }}"
        :class="({{ $checked }}) ? '{{ $on }}' : 'translate-x-1'"></span>
</button>
