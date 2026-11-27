@props(['items' => []])
{{-- $items vem de App\Support\AnData::faqs(); o primeiro já abre. --}}
<div class="divide-y divide-[color:var(--tx-border)] overflow-hidden rounded-2xl border border-themed surface-card"
    x-data="{ open: {{ $items[0]['id'] ?? 'null' }} }">
    @foreach ($items as $item)
        <div>
            <button type="button" :aria-expanded="open === {{ $item['id'] }}"
                @click="open = open === {{ $item['id'] }} ? null : {{ $item['id'] }}"
                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left">
                <span class="text-sm font-medium text-heading"
                    data-i18n="{{ $item['questionKey'] }}" x-text="$t('{{ $item['questionKey'] }}')"></span>
                <x-icon name="chevron-down" :size="18" class="shrink-0 text-muted transition-transform"
                    ::class="open === {{ $item['id'] }} ? 'rotate-180' : ''" />
            </button>
            <p x-show="open === {{ $item['id'] }}" x-collapse x-cloak class="px-5 pb-5 text-sm text-muted"
                data-i18n="{{ $item['answerKey'] }}" x-text="$t('{{ $item['answerKey'] }}')"></p>
        </div>
    @endforeach
</div>
