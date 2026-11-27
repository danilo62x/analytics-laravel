{{-- Conteúdo compartilhado do <head> + bootstrap do window.AN para todos os layouts. --}}
<meta charset="UTF-8" />
<link rel="icon" type="image/svg+xml" href="/favicon.svg" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="theme-color" content="#465fff" />
<title>{{ isset($pageTitle) && $pageTitle ? $pageTitle . ' — ' : '' }}Prisma Analytics — Analytics de produto</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    // Base canônica compartilhada com as stores do Alpine
    // (espelha analytics/react src/data + src/stores).
    window.AN = {
        sessionsSeries: @json(\App\Support\AnData::sessionsSeriesAll()),
        dauSeries: @json(\App\Support\AnData::dauSeriesAll()),
        signupsSeries: @json(\App\Support\AnData::signupsSeriesAll()),
        upgradesSeries: @json(\App\Support\AnData::upgradesSeriesAll()),
        revenueSeries: @json(\App\Support\AnData::revenueSeriesAll()),
        activeUsers: @json(\App\Support\AnData::ACTIVE_USERS),
        sessions30d: {{ \App\Support\AnData::SESSIONS_30D }},
        periods: @json(\App\Support\AnData::PERIODS),
        events: @json(\App\Support\AnData::events()),
        stepDelayMinutes: @json(\App\Support\AnData::stepDelayMinutes()),
        defaultFunnel: @json(\App\Support\AnData::DEFAULT_FUNNEL),
        cohorts: @json(\App\Support\AnData::cohorts()),
        topPagesBase: @json(\App\Support\AnData::topPagesBase()),
        trafficSourcesBase: @json(\App\Support\AnData::trafficSourcesBase()),
        segments: @json(\App\Support\AnData::segments()),
        segmentProperties: @json(\App\Support\AnData::SEGMENT_PROPERTIES),
        reports: @json(\App\Support\AnData::reports()),
        alerts: @json(\App\Support\AnData::alerts()),
        metrics: @json(\App\Support\AnData::metrics()),
        apiKeys: @json(\App\Support\AnData::apiKeys()),
        plans: @json(\App\Support\AnData::plans()),
        features: @json(\App\Support\AnData::features()),
        team: @json(\App\Support\AnData::team()),
        testimonials: @json(\App\Support\AnData::testimonials()),
        faqs: @json(\App\Support\AnData::faqs()),
        user: @json(session('user')),
    };
</script>
@stack('head')
