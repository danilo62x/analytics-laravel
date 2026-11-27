<?php

namespace App\Support;

/**
 * Prisma Analytics — base de dados fictícia.
 *
 * Porte fiel de analytics/react `src/data/mock.ts`, `src/data/query.ts` e
 * `src/lib/metrics.ts`. As garantias do template são preservadas:
 *
 *  - as séries diárias nascem de uma forma determinística (mulberry32) e são
 *    normalizadas para que a soma dos últimos 30 dias bata exatamente com o
 *    total declarado — é daí que saem os KPIs;
 *  - o funil é monotônico: cada etapa vale `min(anterior × 0,97, únicos do evento)`;
 *  - todas as datas são relativas a hoje.
 */
class AnData
{
    // ---- Totais de referência (janela de 30 dias) ------------------------
    // Toda a base numérica do template sai daqui. As telas consomem estes
    // mesmos números por caminhos diferentes, então nada se contradiz.

    public const SESSIONS_30D = 412850;
    public const SIGNUPS_30D = 9880;
    public const UPGRADES_30D = 1180;
    public const REVENUE_30D = 486200;

    /** Usuários únicos por janela — não é somatório de série diária. */
    public const ACTIVE_USERS = ['7d' => 14900, '30d' => 28400, '90d' => 52600];

    public const PERIODS = ['7d', '30d', '90d'];

    /** Funil de ativação sugerido ao abrir o construtor. */
    public const DEFAULT_FUNNEL = [
        'ev-session-start',
        'ev-signup-completed',
        'ev-project-created',
        'ev-event-received',
        'ev-plan-upgraded',
    ];

    /** Propriedades disponíveis no construtor de condições. */
    public const SEGMENT_PROPERTIES = [
        'plano',
        'origem',
        'dispositivo',
        'pais',
        'membros_do_projeto',
        'dias_desde_cadastro',
        'sessoes_14d',
        'primeiro_evento',
    ];

    /**
     * Conjunto `people` do monorepo (IDs Unsplash já verificados). Esta tela é
     * feita de dados: nenhuma foto de produto, só avatares.
     */
    private const PEOPLE = [
        '1500648767791-00dcc994a43e',
        '1494790108377-be9c29b29330',
        '1507003211169-0a1dd7228f2d',
        '1438761681033-6461ffad8d80',
        '1633332755192-727a05c4013d',
        '1573496359142-b8d87734a5a2',
    ];

    /** @var array<string,mixed> */
    private static array $cache = [];

    // ---------------------------------------------------------------------
    // Aritmética de 32 bits (espelha `>>> 0` e `Math.imul` do JavaScript)
    // ---------------------------------------------------------------------

    private static function u32(int $x): int
    {
        return $x & 0xFFFFFFFF;
    }

    /** Multiplicação de 32 bits com truncamento — igual a `Math.imul`. */
    private static function imul(int $a, int $b): int
    {
        $a = self::u32($a);
        $b = self::u32($b);
        $al = $a & 0xFFFF;
        $ah = ($a >> 16) & 0xFFFF;
        $bl = $b & 0xFFFF;
        $bh = ($b >> 16) & 0xFFFF;

        return self::u32($al * $bl + ((($al * $bh + $ah * $bl) & 0xFFFF) << 16));
    }

    /** Hash estável de string (h * 31 + code) — usado em seeds e avatares. */
    public static function hash(string $s): int
    {
        $h = 0;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $h = self::u32($h * 31 + ord($s[$i]));
        }

        return $h;
    }

    /**
     * PRNG determinístico mulberry32 — o mesmo seed devolve sempre a mesma
     * sequência, no PHP e no JavaScript.
     *
     * @return callable():float
     */
    private static function mulberry(int $seed): callable
    {
        $a = self::u32($seed);

        return function () use (&$a): float {
            $a = self::u32($a + 0x6D2B79F5);
            $t = self::imul($a ^ ($a >> 15), 1 | $a);
            $t = self::u32($t + self::imul($t ^ ($t >> 7), 61 | $t)) ^ $t;

            return (($t ^ ($t >> 14)) & 0xFFFFFFFF) / 4294967296;
        };
    }

    // ---------------------------------------------------------------------
    // Datas
    // ---------------------------------------------------------------------

    /** Meia-noite de hoje, no fuso da aplicação — âncora de todas as séries. */
    private static function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today');
    }

    private static function isoDay(\DateTimeImmutable $d): string
    {
        return $d->format('Y-m-d');
    }

    private static function shiftDays(\DateTimeImmutable $base, int $days): \DateTimeImmutable
    {
        return $base->modify(($days >= 0 ? '+' : '-').abs($days).' days');
    }

    /** Segunda-feira da semana de uma data. */
    private static function mondayOf(\DateTimeImmutable $base): \DateTimeImmutable
    {
        $diff = ((int) $base->format('w') + 6) % 7;

        return self::shiftDays($base, -$diff);
    }

    /** Data relativa a hoje, em ISO curto. */
    public static function dayAgo(int $days): string
    {
        return self::isoDay(self::shiftDays(self::today(), -$days));
    }

    // ---------------------------------------------------------------------
    // Séries diárias
    // ---------------------------------------------------------------------

    /**
     * Forma de 90 dias: tendência de crescimento suave + sazonalidade semanal
     * (fim de semana mais fraco) + ruído estável. O valor absoluto vem depois,
     * na normalização — é o que garante que o gráfico bata com os KPIs.
     *
     * @return list<float>
     */
    private static function shape(int $seed): array
    {
        $rnd = self::mulberry($seed);
        $base = self::today();
        $out = [];
        for ($i = 89; $i >= 0; $i--) {
            $d = self::shiftDays($base, -$i);
            $growth = 1 + (89 - $i) * 0.0032;
            $dow = (int) $d->format('w');
            $weekly = $dow === 0 ? 0.72 : ($dow === 6 ? 0.78 : ($dow === 1 ? 1.08 : 1));
            $noise = 0.92 + $rnd() * 0.16;
            $out[] = $growth * $weekly * $noise;
        }

        return $out;
    }

    /**
     * Converte a forma em série diária cujo somatório dos últimos 30 dias é
     * exatamente `$target30`. É daí que saem os totais mostrados nos KPIs.
     *
     * @return list<array{date:string,value:int}>
     */
    private static function series(int $seed, int $target30): array
    {
        $raw = self::shape($seed);
        $sum30 = array_sum(array_slice($raw, -30));
        $k = $target30 / $sum30;
        $base = self::today();

        $points = [];
        foreach ($raw as $i => $v) {
            $points[] = [
                'date' => self::isoDay(self::shiftDays($base, -(89 - $i))),
                'value' => max(1, (int) round($v * $k)),
            ];
        }

        // Corrige o resíduo do arredondamento no último dia para fechar o total.
        $got = 0;
        foreach (array_slice($points, -30) as $p) {
            $got += $p['value'];
        }
        $last = count($points) - 1;
        $points[$last]['value'] = max(1, $points[$last]['value'] + ($target30 - $got));

        return $points;
    }

    /** @return list<array{date:string,value:int}> */
    public static function sessionsSeriesAll(): array
    {
        return self::$cache['sessions'] ??= self::series(20260808, self::SESSIONS_30D);
    }

    /**
     * Usuários ativos por dia — cada sessão vale ~1,48 por usuário no período.
     *
     * @return list<array{date:string,value:int}>
     */
    public static function dauSeriesAll(): array
    {
        return self::$cache['dau'] ??= array_map(
            fn (array $p) => ['date' => $p['date'], 'value' => (int) round($p['value'] / 1.48)],
            self::sessionsSeriesAll()
        );
    }

    /** @return list<array{date:string,value:int}> */
    public static function signupsSeriesAll(): array
    {
        return self::$cache['signups'] ??= self::series(778211, self::SIGNUPS_30D);
    }

    /** @return list<array{date:string,value:int}> */
    public static function upgradesSeriesAll(): array
    {
        return self::$cache['upgrades'] ??= self::series(410093, self::UPGRADES_30D);
    }

    /** @return list<array{date:string,value:int}> */
    public static function revenueSeriesAll(): array
    {
        return self::$cache['revenue'] ??= self::series(915544, self::REVENUE_30D);
    }

    // ---------------------------------------------------------------------
    // Eventos
    // ---------------------------------------------------------------------

    /**
     * Sementes dos eventos. `delay` é o tempo mediano, em minutos, entre a
     * etapa anterior do funil e este evento.
     *
     * @return list<array<string,mixed>>
     */
    private static function eventSeeds(): array
    {
        return [
            [
                'id' => 'ev-session-start',
                'name' => 'session_start',
                'label' => 'Sessão iniciada',
                'category' => 'navegacao',
                'volume' => 412850,
                'uniqueUsers' => 28400,
                'trend' => 8.4,
                'delay' => 0,
                'properties' => [
                    ['name' => 'device', 'type' => 'string', 'sample' => ['desktop', 'mobile', 'tablet']],
                    ['name' => 'browser', 'type' => 'string', 'sample' => ['Chrome', 'Safari', 'Firefox', 'Edge']],
                    ['name' => 'country', 'type' => 'string', 'sample' => ['BR', 'PT', 'MX', 'US']],
                    ['name' => 'is_returning', 'type' => 'boolean', 'sample' => ['true', 'false']],
                ],
            ],
            [
                'id' => 'ev-page-view',
                'name' => 'page_view',
                'label' => 'Página visualizada',
                'category' => 'navegacao',
                'volume' => 1284310,
                'uniqueUsers' => 27960,
                'trend' => 6.1,
                'delay' => 1,
                'properties' => [
                    ['name' => 'path', 'type' => 'string', 'sample' => ['/', '/precos', '/app', '/app/funil']],
                    ['name' => 'referrer', 'type' => 'string', 'sample' => ['google', 'direto', 'indicacao', 'newsletter']],
                    ['name' => 'load_ms', 'type' => 'number', 'sample' => ['380', '640', '1120']],
                ],
            ],
            [
                'id' => 'ev-signup-started',
                'name' => 'signup_started',
                'label' => 'Cadastro iniciado',
                'category' => 'aquisicao',
                'volume' => 21470,
                'uniqueUsers' => 14230,
                'trend' => 11.9,
                'delay' => 3,
                'properties' => [
                    ['name' => 'plan_intent', 'type' => 'string', 'sample' => ['essencial', 'crescimento', 'escala']],
                    ['name' => 'campaign', 'type' => 'string', 'sample' => ['organico', 'newsletter', 'webinar-junho']],
                    ['name' => 'has_invite', 'type' => 'boolean', 'sample' => ['false', 'true']],
                ],
            ],
            [
                'id' => 'ev-signup-completed',
                'name' => 'signup_completed',
                'label' => 'Cadastro concluído',
                'category' => 'aquisicao',
                'volume' => 9880,
                'uniqueUsers' => 9880,
                'trend' => 9.2,
                'delay' => 6,
                'properties' => [
                    ['name' => 'plan_intent', 'type' => 'string', 'sample' => ['essencial', 'crescimento', 'escala']],
                    ['name' => 'company_size', 'type' => 'string', 'sample' => ['1-10', '11-50', '51-200', '200+']],
                    ['name' => 'confirmed_email', 'type' => 'boolean', 'sample' => ['true', 'false']],
                ],
            ],
            [
                'id' => 'ev-project-created',
                'name' => 'project_created',
                'label' => 'Projeto criado',
                'category' => 'ativacao',
                'volume' => 7640,
                'uniqueUsers' => 6420,
                'trend' => 14.3,
                'delay' => 42,
                'properties' => [
                    ['name' => 'environment', 'type' => 'string', 'sample' => ['producao', 'homologacao', 'local']],
                    ['name' => 'members', 'type' => 'number', 'sample' => ['1', '3', '8', '14']],
                ],
            ],
            [
                'id' => 'ev-sdk-installed',
                'name' => 'sdk_installed',
                'label' => 'SDK instalado',
                'category' => 'ativacao',
                'volume' => 5210,
                'uniqueUsers' => 4980,
                'trend' => 12.7,
                'delay' => 96,
                'properties' => [
                    ['name' => 'sdk', 'type' => 'string', 'sample' => ['javascript', 'react-native', 'php', 'python']],
                    ['name' => 'version', 'type' => 'string', 'sample' => ['3.2.0', '3.1.4', '2.9.8']],
                ],
            ],
            [
                'id' => 'ev-event-received',
                'name' => 'event_received',
                'label' => 'Primeiro evento recebido',
                'category' => 'ativacao',
                'volume' => 4310,
                'uniqueUsers' => 4310,
                'trend' => 15.8,
                'delay' => 128,
                'properties' => [
                    ['name' => 'source', 'type' => 'string', 'sample' => ['web', 'app', 'servidor']],
                    ['name' => 'latency_ms', 'type' => 'number', 'sample' => ['120', '340', '890']],
                ],
            ],
            [
                'id' => 'ev-dashboard-viewed',
                'name' => 'dashboard_viewed',
                'label' => 'Painel aberto',
                'category' => 'engajamento',
                'volume' => 186420,
                'uniqueUsers' => 12740,
                'trend' => 4.6,
                'delay' => 18,
                'properties' => [
                    ['name' => 'view', 'type' => 'string', 'sample' => ['visao-geral', 'funil', 'coortes', 'eventos']],
                    ['name' => 'period', 'type' => 'string', 'sample' => ['7d', '30d', '90d']],
                ],
            ],
            [
                'id' => 'ev-report-exported',
                'name' => 'report_exported',
                'label' => 'Relatório exportado',
                'category' => 'engajamento',
                'volume' => 12930,
                'uniqueUsers' => 3180,
                'trend' => 21.4,
                'delay' => 220,
                'properties' => [
                    ['name' => 'format', 'type' => 'string', 'sample' => ['csv', 'xlsx', 'pdf']],
                    ['name' => 'rows', 'type' => 'number', 'sample' => ['120', '4800', '25000']],
                ],
            ],
            [
                'id' => 'ev-alert-triggered',
                'name' => 'alert_triggered',
                'label' => 'Alerta disparado',
                'category' => 'engajamento',
                'volume' => 3640,
                'uniqueUsers' => 1520,
                'trend' => -6.3,
                'delay' => 380,
                'properties' => [
                    ['name' => 'channel', 'type' => 'string', 'sample' => ['email', 'slack', 'webhook']],
                    ['name' => 'severity', 'type' => 'string', 'sample' => ['aviso', 'critico']],
                ],
            ],
            [
                'id' => 'ev-checkout-started',
                'name' => 'checkout_started',
                'label' => 'Checkout iniciado',
                'category' => 'receita',
                'volume' => 2870,
                'uniqueUsers' => 2410,
                'trend' => 18.2,
                'delay' => 1440,
                'properties' => [
                    ['name' => 'plan', 'type' => 'string', 'sample' => ['essencial', 'crescimento', 'escala']],
                    ['name' => 'cycle', 'type' => 'string', 'sample' => ['mensal', 'anual']],
                    ['name' => 'coupon', 'type' => 'string', 'sample' => ['nenhum', 'INDICA10', 'ANUAL20']],
                ],
            ],
            [
                'id' => 'ev-plan-upgraded',
                'name' => 'plan_upgraded',
                'label' => 'Plano contratado',
                'category' => 'receita',
                'volume' => 1180,
                'uniqueUsers' => 1180,
                'trend' => 16.5,
                'delay' => 1980,
                'properties' => [
                    ['name' => 'plan', 'type' => 'string', 'sample' => ['essencial', 'crescimento', 'escala']],
                    ['name' => 'mrr', 'type' => 'number', 'sample' => ['149', '449', '1290']],
                    ['name' => 'annual', 'type' => 'boolean', 'sample' => ['false', 'true']],
                ],
            ],
        ];
    }

    /**
     * 14 pontos diários coerentes com o volume de 30 dias do evento.
     *
     * @param  array<string,mixed>  $seed
     * @return list<int>
     */
    private static function sparkFor(array $seed): array
    {
        $rnd = self::mulberry(self::hash($seed['id']));
        $daily = $seed['volume'] / 30;
        $out = [];
        for ($i = 0; $i < 14; $i++) {
            $drift = 1 + (($i - 6.5) / 13) * ($seed['trend'] / 100);
            $out[] = max(1, (int) round($daily * $drift * (0.88 + $rnd() * 0.24)));
        }

        return $out;
    }

    /** @return list<array<string,mixed>> */
    public static function events(): array
    {
        return self::$cache['events'] ??= array_map(function (array $s) {
            return [
                'id' => $s['id'],
                'name' => $s['name'],
                'label' => $s['label'],
                'category' => $s['category'],
                'volume' => $s['volume'],
                'uniqueUsers' => $s['uniqueUsers'],
                'trend' => $s['trend'],
                'sparkline' => self::sparkFor($s),
                'properties' => $s['properties'],
            ];
        }, self::eventSeeds());
    }

    /**
     * Minutos medianos entre a etapa anterior do funil e o evento.
     *
     * @return array<string,int>
     */
    public static function stepDelayMinutes(): array
    {
        $out = [];
        foreach (self::eventSeeds() as $s) {
            $out[$s['id']] = $s['delay'];
        }

        return $out;
    }

    // ---------------------------------------------------------------------
    // Coortes
    // ---------------------------------------------------------------------

    /**
     * 8 coortes semanais. A soma das 4 mais recentes é exatamente SIGNUPS_30D
     * (9.880) e o total das 8 semanas, 19.760 — o dobro, como manda a série.
     *
     * @return list<array{cohort:string,size:int,retention:list<int>}>
     */
    public static function cohorts(): array
    {
        return self::$cache['cohorts'] ??= (function () {
            $seeds = [
                ['size' => 2290, 'retention' => [100, 61, 47, 40, 35, 32, 30, 28]],
                ['size' => 2380, 'retention' => [100, 63, 49, 42, 37, 34, 31]],
                ['size' => 2510, 'retention' => [100, 64, 50, 43, 38, 35]],
                ['size' => 2700, 'retention' => [100, 66, 52, 45, 40]],
                ['size' => 2520, 'retention' => [100, 67, 53, 46]],
                ['size' => 2430, 'retention' => [100, 65, 51]],
                ['size' => 2560, 'retention' => [100, 68]],
                ['size' => 2370, 'retention' => [100]],
            ];
            $total = count($seeds);
            $today = self::today();

            $out = [];
            foreach ($seeds as $i => $c) {
                $out[] = [
                    'cohort' => self::isoDay(self::mondayOf(self::shiftDays($today, -7 * ($total - 1 - $i)))),
                    'size' => $c['size'],
                    'retention' => $c['retention'],
                ];
            }

            return $out;
        })();
    }

    // ---------------------------------------------------------------------
    // Páginas e origens
    // ---------------------------------------------------------------------

    /** @return list<array{path:string,views:int,uniques:int,avgSeconds:int}> */
    public static function topPagesBase(): array
    {
        return [
            ['path' => '/', 'views' => 312480, 'uniques' => 24190, 'avgSeconds' => 68],
            ['path' => '/app', 'views' => 268940, 'uniques' => 12740, 'avgSeconds' => 214],
            ['path' => '/precos', 'views' => 184220, 'uniques' => 16740, 'avgSeconds' => 96],
            ['path' => '/app/funil', 'views' => 96310, 'uniques' => 8420, 'avgSeconds' => 187],
            ['path' => '/recursos', 'views' => 88640, 'uniques' => 11320, 'avgSeconds' => 74],
            ['path' => '/app/coortes', 'views' => 71520, 'uniques' => 6910, 'avgSeconds' => 203],
            ['path' => '/blog/retencao-de-produto', 'views' => 54180, 'uniques' => 9640, 'avgSeconds' => 142],
            ['path' => '/app/relatorios', 'views' => 42360, 'uniques' => 4870, 'avgSeconds' => 158],
        ];
    }

    /**
     * Somatório = SESSIONS_30D (412.850) e participação = 100%.
     *
     * @return list<array{source:string,sessions:int,share:int}>
     */
    public static function trafficSourcesBase(): array
    {
        return [
            ['source' => 'Busca orgânica', 'sessions' => 148626, 'share' => 36],
            ['source' => 'Direto', 'sessions' => 111470, 'share' => 27],
            ['source' => 'Indicação', 'sessions' => 61928, 'share' => 15],
            ['source' => 'Redes sociais', 'sessions' => 49542, 'share' => 12],
            ['source' => 'E-mail', 'sessions' => 28900, 'share' => 7],
            ['source' => 'Campanhas pagas', 'sessions' => 12384, 'share' => 3],
        ];
    }

    // ---------------------------------------------------------------------
    // Segmentos, relatórios e alertas
    // ---------------------------------------------------------------------

    /** @return list<array<string,mixed>> */
    public static function segments(): array
    {
        return [
            [
                'id' => 'sg-ativados',
                'name' => 'Contas ativadas',
                'description' => 'Já receberam o primeiro evento pelo SDK — a fronteira do "aha moment".',
                'conditions' => [
                    ['property' => 'primeiro_evento', 'operator' => 'eq', 'value' => 'recebido'],
                    ['property' => 'dias_desde_cadastro', 'operator' => 'lt', 'value' => '30'],
                ],
                'estimatedUsers' => 4310,
                'createdAt' => self::dayAgo(63),
            ],
            [
                'id' => 'sg-trial',
                'name' => 'Em avaliação',
                'description' => 'Cadastraram nos últimos 14 dias e ainda não contrataram um plano.',
                'conditions' => [
                    ['property' => 'plano', 'operator' => 'eq', 'value' => 'avaliacao'],
                    ['property' => 'dias_desde_cadastro', 'operator' => 'lt', 'value' => '14'],
                ],
                'estimatedUsers' => 3940,
                'createdAt' => self::dayAgo(49),
            ],
            [
                'id' => 'sg-times-grandes',
                'name' => 'Times grandes',
                'description' => 'Projetos com mais de dez pessoas — onde a colaboração pesa mais que o preço.',
                'conditions' => [
                    ['property' => 'membros_do_projeto', 'operator' => 'gt', 'value' => '10'],
                ],
                'estimatedUsers' => 1260,
                'createdAt' => self::dayAgo(41),
            ],
            [
                'id' => 'sg-risco-churn',
                'name' => 'Risco de churn',
                'description' => 'Contas pagas sem nenhuma sessão nas últimas duas semanas.',
                'conditions' => [
                    ['property' => 'plano', 'operator' => 'neq', 'value' => 'avaliacao'],
                    ['property' => 'sessoes_14d', 'operator' => 'lt', 'value' => '1'],
                ],
                'estimatedUsers' => 610,
                'createdAt' => self::dayAgo(28),
            ],
            [
                'id' => 'sg-mobile',
                'name' => 'Uso majoritário no celular',
                'description' => 'Mais da metade das sessões vem de dispositivos móveis.',
                'conditions' => [
                    ['property' => 'dispositivo', 'operator' => 'eq', 'value' => 'mobile'],
                ],
                'estimatedUsers' => 12180,
                'createdAt' => self::dayAgo(21),
            ],
            [
                'id' => 'sg-indicacao',
                'name' => 'Vieram por indicação',
                'description' => 'Chegaram por link de indicação de outro cliente.',
                'conditions' => [
                    ['property' => 'origem', 'operator' => 'contains', 'value' => 'indicacao'],
                ],
                'estimatedUsers' => 4220,
                'createdAt' => self::dayAgo(12),
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function reports(): array
    {
        return [
            [
                'id' => 'rp-semanal',
                'name' => 'Resumo semanal do produto',
                'description' => 'Usuários ativos, sessões e conversão da semana, com comparação contra a anterior.',
                'metric' => 'activeUsers',
                'period' => '7d',
                'schedule' => 'semanal',
                'recipients' => ['marina@prisma.com', 'produto@prisma.com'],
                'lastRunAt' => self::dayAgo(2),
            ],
            [
                'id' => 'rp-ativacao',
                'name' => 'Funil de ativação',
                'description' => 'Do cadastro ao primeiro evento recebido, etapa a etapa, com tempo médio.',
                'metric' => 'conversion',
                'period' => '30d',
                'schedule' => 'semanal',
                'recipients' => ['growth@prisma.com'],
                'lastRunAt' => self::dayAgo(4),
            ],
            [
                'id' => 'rp-coortes',
                'name' => 'Retenção por coorte',
                'description' => 'Matriz semanal das últimas oito coortes e a curva média de retenção.',
                'metric' => 'retentionW1',
                'period' => '90d',
                'schedule' => 'mensal',
                'recipients' => ['marina@prisma.com', 'diretoria@prisma.com'],
                'lastRunAt' => self::dayAgo(9),
            ],
            [
                'id' => 'rp-receita',
                'name' => 'Receita por plano',
                'description' => 'Contratações e receita nova, quebradas por plano e ciclo de cobrança.',
                'metric' => 'revenue',
                'period' => '30d',
                'schedule' => 'mensal',
                'recipients' => ['financeiro@prisma.com'],
                'lastRunAt' => self::dayAgo(6),
            ],
            [
                'id' => 'rp-eventos',
                'name' => 'Eventos com maior volume',
                'description' => 'Ranking de eventos por disparos e usuários únicos — usado para revisar custo.',
                'metric' => 'eventVolume',
                'period' => '30d',
                'schedule' => 'nenhum',
                'recipients' => [],
                'lastRunAt' => self::dayAgo(15),
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function alerts(): array
    {
        return [
            [
                'id' => 'al-dau',
                'name' => 'Queda de usuários ativos',
                'metric' => 'activeUsers',
                'operator' => 'lt',
                'threshold' => 7500,
                'channel' => 'slack',
                'active' => true,
                'triggers' => [
                    ['at' => self::dayAgo(3), 'value' => 7180],
                    ['at' => self::dayAgo(10), 'value' => 7042],
                    ['at' => self::dayAgo(24), 'value' => 6890],
                ],
            ],
            [
                'id' => 'al-conversao',
                'name' => 'Conversão abaixo da meta',
                'metric' => 'conversion',
                'operator' => 'lt',
                'threshold' => 10,
                'channel' => 'email',
                'active' => true,
                'triggers' => [
                    ['at' => self::dayAgo(7), 'value' => 9.4],
                    ['at' => self::dayAgo(19), 'value' => 8.8],
                ],
            ],
            [
                'id' => 'al-volume',
                'name' => 'Pico de eventos ingeridos',
                'metric' => 'eventVolume',
                'operator' => 'gt',
                'threshold' => 80000,
                'channel' => 'webhook',
                'active' => true,
                'triggers' => [
                    ['at' => self::dayAgo(5), 'value' => 91340],
                ],
            ],
            [
                'id' => 'al-receita',
                'name' => 'Receita diária abaixo do piso',
                'metric' => 'revenue',
                'operator' => 'lt',
                'threshold' => 12000,
                'channel' => 'email',
                'active' => false,
                'triggers' => [
                    ['at' => self::dayAgo(13), 'value' => 10480],
                    ['at' => self::dayAgo(27), 'value' => 11260],
                ],
            ],
        ];
    }

    /**
     * Métricas oferecidas em relatórios e alertas.
     *
     * @return list<array{key:string,unit:string}>
     */
    public static function metrics(): array
    {
        return [
            ['key' => 'activeUsers', 'unit' => 'number'],
            ['key' => 'sessions', 'unit' => 'number'],
            ['key' => 'conversion', 'unit' => 'percent'],
            ['key' => 'revenue', 'unit' => 'currency'],
            ['key' => 'signups', 'unit' => 'number'],
            ['key' => 'retentionW1', 'unit' => 'percent'],
            ['key' => 'eventVolume', 'unit' => 'number'],
        ];
    }

    /** Chaves de API mostradas em Configurações (fictícias). */
    public static function apiKeys(): array
    {
        return [
            ['id' => 'ak-prod', 'label' => 'Produção', 'token' => 'pk_live_9f4c1b7e2a58d3', 'createdAt' => self::dayAgo(184), 'lastUsedAt' => self::dayAgo(0)],
            ['id' => 'ak-stage', 'label' => 'Homologação', 'token' => 'pk_test_31ade07c9b6f42', 'createdAt' => self::dayAgo(92), 'lastUsedAt' => self::dayAgo(1)],
            ['id' => 'ak-ingest', 'label' => 'Ingestão servidor', 'token' => 'sk_live_c58201fa73be49', 'createdAt' => self::dayAgo(47), 'lastUsedAt' => self::dayAgo(3)],
        ];
    }

    // ---------------------------------------------------------------------
    // Site público
    // ---------------------------------------------------------------------

    /** @return list<array<string,mixed>> */
    public static function plans(): array
    {
        return [
            [
                'id' => 'pl-essencial',
                'key' => 'essencial',
                'monthly' => 149,
                'events' => 100000,
                'seats' => 3,
                'retentionMonths' => 12,
                'featured' => false,
                'featureKeys' => ['events', 'seats', 'retention', 'funnels', 'cohorts', 'export'],
            ],
            [
                'id' => 'pl-crescimento',
                'key' => 'crescimento',
                'monthly' => 449,
                'events' => 1000000,
                'seats' => 10,
                'retentionMonths' => 24,
                'featured' => true,
                'featureKeys' => ['events', 'seats', 'retention', 'funnels', 'cohorts', 'export', 'segments', 'alerts', 'schedule'],
            ],
            [
                'id' => 'pl-escala',
                'key' => 'escala',
                'monthly' => 1290,
                'events' => 10000000,
                'seats' => -1,
                'retentionMonths' => 36,
                'featured' => false,
                'featureKeys' => ['events', 'seats', 'retention', 'funnels', 'cohorts', 'export', 'segments', 'alerts', 'schedule', 'sso', 'sla', 'warehouse'],
            ],
        ];
    }

    /** @return list<array{id:string,icon:string,key:string,bullets:int}> */
    public static function features(): array
    {
        return [
            ['id' => 'ft-funnels', 'icon' => 'filter', 'key' => 'funnels', 'bullets' => 3],
            ['id' => 'ft-cohorts', 'icon' => 'grid', 'key' => 'cohorts', 'bullets' => 3],
            ['id' => 'ft-retention', 'icon' => 'activity', 'key' => 'retention', 'bullets' => 3],
            ['id' => 'ft-segments', 'icon' => 'users', 'key' => 'segments', 'bullets' => 3],
            ['id' => 'ft-alerts', 'icon' => 'bell', 'key' => 'alerts', 'bullets' => 3],
        ];
    }

    /** URL de avatar determinística por seed — o mesmo nome sempre traz a mesma foto. */
    public static function avatar(string $seed, int $size = 120): string
    {
        $id = self::PEOPLE[self::hash('an-'.$seed) % count(self::PEOPLE)];

        return "https://images.unsplash.com/photo-{$id}?w={$size}&h={$size}&fit=crop&q=70&auto=format";
    }

    /** @return list<array<string,mixed>> */
    public static function team(): array
    {
        return [
            ['id' => 1, 'name' => 'Marina Duarte', 'roleKey' => 'about.team.marina.role', 'bioKey' => 'about.team.marina.bio', 'avatar' => self::avatar('marina')],
            ['id' => 2, 'name' => 'Caio Ferraz', 'roleKey' => 'about.team.caio.role', 'bioKey' => 'about.team.caio.bio', 'avatar' => self::avatar('caio')],
            ['id' => 3, 'name' => 'Bianca Rosales', 'roleKey' => 'about.team.bianca.role', 'bioKey' => 'about.team.bianca.bio', 'avatar' => self::avatar('bianca')],
            ['id' => 4, 'name' => 'Otávio Lins', 'roleKey' => 'about.team.otavio.role', 'bioKey' => 'about.team.otavio.bio', 'avatar' => self::avatar('otavio')],
        ];
    }

    /** @return list<array{id:int,key:string,name:string,avatar:string}> */
    public static function testimonials(): array
    {
        return [
            ['id' => 1, 'key' => 'lume', 'name' => 'Renata Alves', 'avatar' => self::avatar('renata')],
            ['id' => 2, 'key' => 'orbita', 'name' => 'Diego Nakamura', 'avatar' => self::avatar('diego')],
            ['id' => 3, 'key' => 'verde', 'name' => 'Paula Bittencourt', 'avatar' => self::avatar('paula')],
        ];
    }

    /** @return list<array{id:int,questionKey:string,answerKey:string}> */
    public static function faqs(): array
    {
        $out = [];
        for ($i = 1; $i <= 6; $i++) {
            $out[] = ['id' => $i, 'questionKey' => "pricing.faq.q{$i}", 'answerKey' => "pricing.faq.a{$i}"];
        }

        return $out;
    }

    // =====================================================================
    // query.ts — janela de análise
    // =====================================================================

    public static function periodDays(string $period): int
    {
        return $period === '7d' ? 7 : ($period === '30d' ? 30 : 90);
    }

    /**
     * Últimos N dias da série.
     *
     * @param  list<array{date:string,value:int}>  $points
     * @return list<array{date:string,value:int}>
     */
    public static function windowOf(array $points, string $period): array
    {
        return array_slice($points, -self::periodDays($period));
    }

    /**
     * Janela imediatamente anterior, do mesmo tamanho — base das variações.
     *
     * @param  list<array{date:string,value:int}>  $points
     * @return list<array{date:string,value:int}>
     */
    public static function previousWindowOf(array $points, string $period): array
    {
        $n = self::periodDays($period);
        $start = max(0, count($points) - $n * 2);

        return array_slice($points, $start, count($points) - $n - $start);
    }

    /** @param list<array{date:string,value:int}> $points */
    public static function sumOf(array $points): int
    {
        $sum = 0;
        foreach ($points as $p) {
            $sum += $p['value'];
        }

        return $sum;
    }

    /**
     * Variação percentual da janela contra a anterior.
     *
     * @param  list<array{date:string,value:int}>  $points
     */
    public static function deltaOf(array $points, string $period): float
    {
        $now = self::sumOf(self::windowOf($points, $period));
        $before = self::sumOf(self::previousWindowOf($points, $period));
        if (! $before) {
            return 0.0;
        }

        return self::round1((($now - $before) / $before) * 100);
    }

    public static function round1(float $v): float
    {
        return round($v * 10) / 10;
    }

    // ---- KPIs -----------------------------------------------------------

    /** Usuários únicos na janela — não é somatório da série diária. */
    public static function activeUsers(string $period): int
    {
        return self::ACTIVE_USERS[$period];
    }

    public static function sessionsTotal(string $period): int
    {
        return self::sumOf(self::windowOf(self::sessionsSeriesAll(), $period));
    }

    public static function signupsTotal(string $period): int
    {
        return self::sumOf(self::windowOf(self::signupsSeriesAll(), $period));
    }

    public static function upgradesTotal(string $period): int
    {
        return self::sumOf(self::windowOf(self::upgradesSeriesAll(), $period));
    }

    public static function revenueTotal(string $period): int
    {
        return self::sumOf(self::windowOf(self::revenueSeriesAll(), $period));
    }

    /** Cadastros que viraram plano pago na janela, em %. */
    public static function conversionRate(string $period): float
    {
        $signups = self::signupsTotal($period);
        if (! $signups) {
            return 0.0;
        }

        return self::round1((self::upgradesTotal($period) / $signups) * 100);
    }

    public static function avgSessionsPerUser(string $period): float
    {
        return self::round1(self::sessionsTotal($period) / self::activeUsers($period));
    }

    /** Ticket médio das contratações da janela. */
    public static function avgTicket(string $period): int
    {
        $upgrades = self::upgradesTotal($period);
        if (! $upgrades) {
            return 0;
        }

        return (int) round(self::revenueTotal($period) / $upgrades);
    }

    /** @return list<array{date:string,value:int}> */
    public static function dauSeries(string $period): array
    {
        return self::windowOf(self::dauSeriesAll(), $period);
    }

    /** @return list<array{date:string,value:int}> */
    public static function sessionsSeries(string $period): array
    {
        return self::windowOf(self::sessionsSeriesAll(), $period);
    }

    /** @return list<array{date:string,value:int}> */
    public static function revenueSeries(string $period): array
    {
        return self::windowOf(self::revenueSeriesAll(), $period);
    }

    /** @return list<array{date:string,value:int}> */
    public static function signupsSeries(string $period): array
    {
        return self::windowOf(self::signupsSeriesAll(), $period);
    }

    // ---- Eventos --------------------------------------------------------

    /**
     * @param  list<array<string,mixed>>  $list
     * @return array<string,mixed>|null
     */
    public static function eventById(array $list, string $id): ?array
    {
        foreach ($list as $e) {
            if ($e['id'] === $id) {
                return $e;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string,mixed>>  $list
     * @return list<array<string,mixed>>
     */
    public static function filterEvents(array $list, string $search = '', string $category = 'all'): array
    {
        $term = mb_strtolower(trim($search));

        return array_values(array_filter($list, function (array $e) use ($term, $category) {
            if ($category !== '' && $category !== 'all' && $e['category'] !== $category) {
                return false;
            }
            if ($term === '') {
                return true;
            }

            return str_contains(mb_strtolower($e['name']), $term)
                || str_contains(mb_strtolower($e['label']), $term);
        }));
    }

    /**
     * @param  list<array<string,mixed>>  $list
     * @return list<array<string,mixed>>
     */
    public static function topEvents(array $list, int $n = 6): array
    {
        $copy = $list;
        usort($copy, fn ($a, $b) => $b['volume'] <=> $a['volume']);

        return array_slice($copy, 0, $n);
    }

    /**
     * Volume total ingerido na janela — usado no consumo do plano.
     *
     * @param  list<array<string,mixed>>  $list
     */
    public static function totalVolume(array $list, string $period): int
    {
        $base = 0;
        foreach ($list as $e) {
            $base += $e['volume'];
        }

        return (int) round(($base / 30) * self::periodDays($period));
    }

    /** Escala um número de 30 dias para a janela pedida. */
    private static function scaleToPeriod(int $value, string $period): int
    {
        return (int) round(($value * self::sessionsTotal($period)) / self::SESSIONS_30D);
    }

    /** @return list<array{path:string,views:int,uniques:int,avgSeconds:int}> */
    public static function topPages(string $period): array
    {
        return array_map(function (array $p) use ($period) {
            return [
                'path' => $p['path'],
                'views' => self::scaleToPeriod($p['views'], $period),
                'uniques' => min(self::activeUsers($period), self::scaleToPeriod($p['uniques'], $period)),
                'avgSeconds' => $p['avgSeconds'],
            ];
        }, self::topPagesBase());
    }

    /** @return list<array{source:string,sessions:int,share:int}> */
    public static function trafficSources(string $period): array
    {
        return array_map(function (array $s) use ($period) {
            return [
                'source' => $s['source'],
                'sessions' => self::scaleToPeriod($s['sessions'], $period),
                'share' => $s['share'],
            ];
        }, self::trafficSourcesBase());
    }

    // ---- Funil ----------------------------------------------------------

    /**
     * Monta o funil na ordem escolhida. Cada etapa é limitada pelos usuários
     * únicos do próprio evento e pelos que sobreviveram à etapa anterior, então
     * o funil nunca mostra mais gente do que existe na base.
     *
     * @param  list<array<string,mixed>>  $list
     * @param  list<string>  $ids
     * @return list<array{eventId:string,label:string,users:int,dropoff:float,avgMinutes:int}>
     */
    public static function buildFunnel(array $list, array $ids): array
    {
        $delays = self::stepDelayMinutes();
        $steps = [];
        $previous = 0;

        foreach (array_values($ids) as $index => $id) {
            $event = self::eventById($list, $id);
            if (! $event) {
                continue;
            }
            $users = $index === 0
                ? $event['uniqueUsers']
                : min((int) round($previous * 0.97), $event['uniqueUsers']);
            $dropoff = ($index === 0 || $previous === 0)
                ? 0.0
                : self::round1((($previous - $users) / $previous) * 100);

            $steps[] = [
                'eventId' => $id,
                'label' => $event['label'],
                'users' => $users,
                'dropoff' => $dropoff,
                'avgMinutes' => $index === 0 ? 0 : ($delays[$id] ?? 30),
            ];
            $previous = $users;
        }

        return $steps;
    }

    /**
     * Conversão da primeira à última etapa, em %.
     *
     * @param  list<array<string,mixed>>  $steps
     */
    public static function funnelConversion(array $steps): float
    {
        if (count($steps) < 2 || ! $steps[0]['users']) {
            return 0.0;
        }

        return self::round1(($steps[count($steps) - 1]['users'] / $steps[0]['users']) * 100);
    }

    /**
     * Etapa com a maior perda — o gargalo que o time precisa atacar.
     *
     * @param  list<array<string,mixed>>  $steps
     * @return array<string,mixed>|null
     */
    public static function worstStep(array $steps): ?array
    {
        $rest = array_slice($steps, 1);
        if (! $rest) {
            return null;
        }
        usort($rest, fn ($a, $b) => $b['dropoff'] <=> $a['dropoff']);

        return $rest[0];
    }

    /**
     * Tempo total mediano do funil, em minutos.
     *
     * @param  list<array<string,mixed>>  $steps
     */
    public static function funnelMinutes(array $steps): int
    {
        $total = 0;
        foreach ($steps as $s) {
            $total += $s['avgMinutes'];
        }

        return $total;
    }

    // ---- Coortes --------------------------------------------------------

    /**
     * Curva média ponderada pelo tamanho das coortes que observaram a semana.
     *
     * @param  list<array{cohort:string,size:int,retention:list<int>}>  $rows
     * @return list<float>
     */
    public static function retentionCurve(array $rows): array
    {
        $weeks = 0;
        foreach ($rows as $r) {
            $weeks = max($weeks, count($r['retention']));
        }

        $curve = [];
        for ($w = 0; $w < $weeks; $w++) {
            $weighted = 0;
            $size = 0;
            foreach ($rows as $r) {
                if (! isset($r['retention'][$w])) {
                    continue;
                }
                $weighted += $r['retention'][$w] * $r['size'];
                $size += $r['size'];
            }
            $curve[] = $size ? self::round1($weighted / $size) : 0.0;
        }

        return $curve;
    }

    /**
     * Usuários ainda ativos em cada célula da matriz.
     *
     * @param  array{size:int,retention:list<int>}  $row
     */
    public static function cohortUsers(array $row, int $week): int
    {
        if (! isset($row['retention'][$week])) {
            return 0;
        }

        return (int) round(($row['size'] * $row['retention'][$week]) / 100);
    }

    /** @param list<array{size:int}> $rows */
    public static function cohortTotalUsers(array $rows): int
    {
        $total = 0;
        foreach ($rows as $r) {
            $total += $r['size'];
        }

        return $total;
    }

    /** 0..1 para pintar a célula da matriz por intensidade. */
    public static function cellIntensity(float $pct): float
    {
        return min(1.0, max(0.0, $pct / 100));
    }

    // ---- Segmentos ------------------------------------------------------

    /**
     * @param  list<array<string,mixed>>  $list
     * @return array<string,mixed>|null
     */
    public static function segmentById(array $list, string $id): ?array
    {
        foreach ($list as $s) {
            if ($s['id'] === $id) {
                return $s;
            }
        }

        return null;
    }

    /** @param array{property:string,operator:string,value:string} $c */
    private static function conditionHash(array $c): int
    {
        $s = "{$c['property']}|{$c['operator']}|{$c['value']}";
        $h = 7;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $h = self::u32($h * 31 + ord($s[$i]));
        }

        return $h;
    }

    /**
     * Estimativa determinística da audiência de um segmento: cada condição corta
     * uma fatia previsível da base, e o resultado nunca ultrapassa os usuários
     * ativos de 30 dias.
     *
     * @param  list<array{property:string,operator:string,value:string}>  $conditions
     */
    public static function estimateSegment(array $conditions): int
    {
        $base = self::ACTIVE_USERS['30d'];
        if (count($conditions) === 0) {
            return $base;
        }
        $factor = 1.0;
        foreach ($conditions as $c) {
            $factor *= 0.22 + (self::conditionHash($c) % 55) / 100;
        }

        return max(40, (int) round($base * $factor));
    }

    /**
     * Participação do segmento na base ativa, em %.
     *
     * @param  array{estimatedUsers:int}  $segment
     */
    public static function segmentShare(array $segment): float
    {
        return self::round1(($segment['estimatedUsers'] / self::ACTIVE_USERS['30d']) * 100);
    }

    // ---- Relatórios e alertas -------------------------------------------

    /**
     * @param  list<array<string,mixed>>  $list
     * @return list<array<string,mixed>>
     */
    public static function scheduledReports(array $list): array
    {
        return array_values(array_filter($list, fn ($r) => $r['schedule'] !== 'nenhum'));
    }

    /**
     * @param  list<array<string,mixed>>  $list
     * @return list<array<string,mixed>>
     */
    public static function activeAlerts(array $list): array
    {
        return array_values(array_filter($list, fn ($a) => $a['active']));
    }

    /** @param list<array<string,mixed>> $list */
    public static function totalTriggers(array $list): int
    {
        $total = 0;
        foreach ($list as $a) {
            $total += count($a['triggers']);
        }

        return $total;
    }

    /**
     * Disparos de todas as regras, do mais recente para o mais antigo.
     *
     * @param  list<array<string,mixed>>  $list
     * @return list<array{rule:array<string,mixed>,at:string,value:float}>
     */
    public static function triggerHistory(array $list): array
    {
        $out = [];
        foreach ($list as $rule) {
            foreach ($rule['triggers'] as $t) {
                $out[] = ['rule' => $rule, 'at' => $t['at'], 'value' => $t['value']];
            }
        }
        usort($out, fn ($a, $b) => $a['at'] < $b['at'] ? 1 : -1);

        return $out;
    }

    // =====================================================================
    // metrics.ts — formatação independente de locale
    // =====================================================================

    /** Duração curta a partir de segundos: 214 -> "3m34s". */
    public static function formatSeconds(int $seconds): string
    {
        $m = intdiv($seconds, 60);
        $s = (int) round($seconds % 60);
        if ($m === 0) {
            return "{$s}s";
        }

        return $m.'m'.str_pad((string) $s, 2, '0', STR_PAD_LEFT).'s';
    }

    /** Duração a partir de minutos: 1980 -> "1d9h", 96 -> "1h36". */
    public static function formatMinutes(int $minutes): string
    {
        if ($minutes <= 0) {
            return '—';
        }
        $d = intdiv($minutes, 1440);
        $h = intdiv($minutes % 1440, 60);
        $m = (int) round($minutes % 60);
        if ($d > 0) {
            return $h > 0 ? "{$d}d{$h}h" : "{$d}d";
        }
        if ($h > 0) {
            return $m > 0 ? $h.'h'.str_pad((string) $m, 2, '0', STR_PAD_LEFT) : "{$h}h";
        }

        return "{$m}min";
    }
}
