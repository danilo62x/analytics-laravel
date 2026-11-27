@props([
    'titleKey' => '',
    'titleFallback' => '',
    'subtitleKey' => null,
    'subtitleFallback' => '',
    'subtitle' => null,
])
{{-- Cartão padrão de gráfico/quadro: título à esquerda, controle à direita.
     $subtitle (opcional) é uma expressão Alpine, para legendas interpoladas.
     Sem x-data de propósito: assim os x-ref do slot ficam registrados no
     componente da página, que é quem monta os gráficos. --}}
<section {{ $attributes->merge(['class' => 'surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6']) }}>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-heading" data-i18n="{{ $titleKey }}" x-text="$t('{{ $titleKey }}')">{{ $titleFallback }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-muted" x-text="{{ $subtitle }}"></p>
            @elseif ($subtitleKey)
                <p class="mt-0.5 text-xs text-muted" data-i18n="{{ $subtitleKey }}" x-text="$t('{{ $subtitleKey }}')">{{ $subtitleFallback }}</p>
            @endif
        </div>
        @isset($action)
            <div class="shrink-0">{{ $action }}</div>
        @endisset
    </header>
    <div class="mt-5">{{ $slot }}</div>
</section>
