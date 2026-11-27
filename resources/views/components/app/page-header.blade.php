@props([
    'title' => '',
    'titleFallback' => '',
    'subtitle' => null,
    'subtitleFallback' => '',
    'crumbs' => [],
])
{{-- $title / $subtitle são chaves i18n resolvidas de forma reativa por $t; os
     *Fallback rendem a cópia pt-BR no servidor, antes do Alpine hidratar.
     $crumbs: [['key' => 'appNav.overview', 'fallback' => '…', 'href' => '/app', 'icon' => 'dashboard'], …] --}}
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" x-data>
    <div>
        @if (count($crumbs))
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="flex flex-wrap items-center gap-1.5 text-sm">
                    @foreach ($crumbs as $i => $crumb)
                        @php($last = $i === count($crumbs) - 1)
                        <li class="flex items-center gap-1.5">
                            @if (!empty($crumb['href']) && !$last)
                                <a href="{{ $crumb['href'] }}"
                                    class="inline-flex items-center gap-1.5 text-muted transition hover:text-brand-600 dark:hover:text-brand-400">
                                    @isset($crumb['icon'])<x-icon name="{{ $crumb['icon'] }}" :size="15" />@endisset
                                    <span data-i18n="{{ $crumb['key'] }}" x-text="$t('{{ $crumb['key'] }}')">{{ $crumb['fallback'] ?? '' }}</span>
                                </a>
                            @else
                                <span @if ($last) aria-current="page" @endif
                                    class="inline-flex items-center gap-1.5 {{ $last ? 'font-medium text-heading' : 'text-muted' }}">
                                    @isset($crumb['icon'])<x-icon name="{{ $crumb['icon'] }}" :size="15" />@endisset
                                    <span data-i18n="{{ $crumb['key'] }}" x-text="$t('{{ $crumb['key'] }}')">{{ $crumb['fallback'] ?? '' }}</span>
                                </span>
                            @endif
                            @unless ($last)
                                <x-icon name="chevron-right" :size="14" class="text-gray-400" />
                            @endunless
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="text-2xl font-bold text-heading" data-i18n="{{ $title }}" x-text="$t('{{ $title }}')">{{ $titleFallback }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-muted" data-i18n="{{ $subtitle }}" x-text="$t('{{ $subtitle }}')">{{ $subtitleFallback }}</p>
        @endif
    </div>
    @isset($action)
        <div class="shrink-0">{{ $action }}</div>
    @endisset
</div>
