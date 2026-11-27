@props(['category' => "''"])
{{-- $category é uma expressão Alpine (ex.: "event.category"). --}}
@php($colors = [
    'navegacao' => 'gray',
    'aquisicao' => 'brand',
    'ativacao' => 'success',
    'engajamento' => 'warning',
    'receita' => 'error',
])
<span x-data>
    @foreach ($colors as $cat => $color)
        <template x-if="({{ $category }}) === '{{ $cat }}'">
            <x-ui.badge :color="$color">
                <span data-i18n="eventCategories.{{ $cat }}" x-text="$t('eventCategories.{{ $cat }}')"></span>
            </x-ui.badge>
        </template>
    @endforeach
</span>
