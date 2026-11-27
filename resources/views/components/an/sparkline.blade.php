@props([
    'points' => '[]',
    'width' => 96,
    'height' => 28,
    'color' => null,
])
{{-- Gráfico em miniatura em SVG puro, sem biblioteca. $points é uma expressão
     Alpine (array de números). O preenchimento usa fill-opacity em vez de um
     <linearGradient>, para não repetir o mesmo id dentro de x-for. --}}
<span x-data="{ get spark() { return window.anHelpers.sparkline({{ $points }}, {{ $width }}, {{ $height }}, {{ $color ? "'" . $color . "'" : 'null' }}); } }"
    x-show="spark.line" class="inline-block">
    <svg width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}" class="overflow-visible" aria-hidden="true">
        <path :d="spark.area" :fill="spark.stroke" fill-opacity="0.18" />
        <path :d="spark.line" fill="none" :stroke="spark.stroke" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" />
    </svg>
</span>
