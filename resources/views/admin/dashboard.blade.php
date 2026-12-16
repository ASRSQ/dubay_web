<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel administrativo · Dubay</title>
    @vite('resources/css/app.css')
    @vite('resources/js/admin/dashboard.js')
    <style>
        .dubay-shell { min-height: 100vh; }
        .dubay-sidebar { padding: 1.25rem; background: #101d2b; border-bottom: 1px solid #30475b; }
        .dubay-brand { border-bottom: 1px solid #30475b; padding-bottom: 1rem; }
        .dubay-unit-list { display: grid; gap: .45rem; }
        .dubay-unit-list a { display: block; padding: .55rem .8rem; color: #abc0ce; border: 1px solid #30475b; border-radius: .55rem; }
        .dubay-unit-list a:hover, .dubay-unit-list a:focus-visible { color: #f4f7fb; border-color: #edc88e; }
        .dubay-unit-list a[aria-current="page"] { color: #edc88e; border-color: #796950; background: #1e3245; }
        .dubay-content { width: 100%; }
        .dubay-strategic-filters { display: flex; flex-wrap: wrap; align-items: end; gap: .6rem; min-width: 0; }
        .dubay-strategic-filters label { display: grid; flex: 1 1 9rem; min-width: 0; gap: .25rem; color: #abc0ce; font-size: .75rem; }
        .dubay-strategic-filters select, .dubay-strategic-filters input, .dubay-strategic-filters button { min-height: 2.75rem; padding: 0 .65rem; min-width: 0; color-scheme: dark; border: 1px solid #53697b; border-radius: .55rem; background: #101d2b; color: #f4f7fb; }
        .dubay-strategic-filters button { background: #edc88e; color: #101d2b; border-color: #edc88e; font-weight: 650; }
        .dubay-calendar-help { flex-basis: 100%; color: #abc0ce; font-size: .75rem; }
        .dubay-calendar-reset { padding: .65rem 0; color: #edc88e; font-size: .8rem; text-decoration: underline; }
        .dubay-kpi-table th:first-child { position: sticky; left: 0; background: #162638; }
        .dubay-kpi-table thead th:first-child { background: #1e3245; }
        .dubay-kpi-table [data-month-selected] { color: #edc88e; background: #24354a; }
        .dubay-kpi-strip { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 9rem), 1fr)); gap: .7rem; }
        .dubay-kpi-tile { min-width: 0; padding: .8rem 1rem; border: 1px solid #30475b; border-radius: .65rem; background: #162638; }
        .dubay-kpi-tile h2 { font-size: .8rem; color: #abc0ce; }
        .dubay-kpi-tile strong { display: block; margin-top: .2rem; color: #edc88e; font-size: clamp(1.05rem,2vw,1.5rem); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .dubay-kpi-panel { margin-top: 1rem; padding: 1rem; min-width: 0; background: #162638; border: 1px solid #30475b; border-radius: .75rem; }
        .dubay-kpi-panel > h2 { margin-bottom: .75rem; font-size: 1.05rem; font-weight: 650; }
        .dubay-kpi-scroll { overflow-x: auto; overscroll-behavior-inline: contain; }
        .dubay-kpi-table { width: 100%; min-width: 42rem; border-collapse: collapse; font-size: .875rem; }
        .dubay-kpi-table thead { background: #1e3245; color: #c4d2dd; }
        .dubay-kpi-table :is(th,td) { text-align: right; padding: .65rem; font-variant-numeric: tabular-nums; }
        .dubay-kpi-table :is(th,td):first-child { text-align: left; }
        .dubay-kpi-table tbody tr { border-bottom: 1px solid #30475b; }
        .dubay-kpi-table small { display: block; font-weight: 400; color: #abc0ce; }
        .dubay-kpi-toggle { display: inline-flex; gap: .75rem; margin-bottom: .8rem; color: #edc88e; font-size: .85rem; }
        .dubay-kpi-panel:has(input[value="table"]:checked) .dubay-kpi-bars,
        .dubay-kpi-panel:has(input[value="chart"]:checked) .dubay-kpi-scroll { display: none; }
        .dubay-kpi-bars { display: grid; gap: .7rem; }
        .dubay-kpi-bars li { display: grid; gap: .25rem; }
        .dubay-kpi-bars meter { width: 100%; height: .85rem; accent-color: #edc88e; }
        .dubay-kpi-bars meter::-webkit-meter-optimum-value { background: #edc88e; }
        @media (min-width: 64rem) {
            .dubay-shell { display: grid; grid-template-columns: 15rem minmax(0, 1fr); align-items: start; }
            .dubay-sidebar { position: sticky; top: 0; min-height: 100vh; border-right: 1px solid #30475b; border-bottom: 0; }
        }
        @media (max-width: 63.99rem) {
            .dubay-unit-list { display: flex; flex-wrap: wrap; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#0b1420] font-sans text-[#f4f7fb] antialiased">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:bg-white focus:p-3 focus:text-black">
        Ir para o conteúdo
    </a>

    <div class="dubay-shell">
        <aside class="dubay-sidebar">
            <div class="dubay-brand">
                <p class="font-serif text-2xl tracking-[0.18em] text-[#edc88e]">DUBAY</p>
                <p class="text-xs tracking-widest text-[#abc0ce]">IMAGEM MASCULINA · GESTÃO</p>
            </div>
            <nav aria-label="Visão e unidades" class="mt-5">
                <p class="mb-2 text-xs font-semibold tracking-widest text-[#edc88e] uppercase">Visão e unidades</p>
                <ul class="dubay-unit-list">
                    @foreach (['' => 'Todas as unidades'] + $unitOptions as $id => $label)
                        <li>
                            <a href="{{ route('admin.dashboard', array_filter(['month' => $selectedMonth, 'unit_id' => $id, 'from' => $from ?? '', 'to' => $to ?? '', 'indicator_id' => $selectedRubric ?? '', 'ranking_from' => $professionalRankings['from'] ?? null, 'ranking_to' => $professionalRankings['to'] ?? null])) }}"
                                @if (($professionalRankings['unit'] ?? $selectedUnit ?? '') === $id && ! $unitError) aria-current="page" @endif>
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

    <main id="conteudo" tabindex="-1" class="dubay-content mx-auto min-w-0 max-w-[100rem] px-5 pt-8 pb-12 focus-visible:outline-[#edc88e] sm:px-8 sm:pt-12 lg:px-10">
        <header class="flex min-w-0 flex-wrap items-end justify-between gap-4 rounded-xl border border-[#344d5f] bg-[#162638] p-4 sm:p-5">
            <div class="min-w-0">
                @if ($simulated)
                    <p class="mb-3 inline-flex flex-wrap items-baseline gap-x-2 rounded-md border border-[#796950] bg-[#213244] px-2.5 py-1.5 text-sm text-[#c4d2dd]">
                        <strong class="text-[#edc88e]">Dados simulados</strong>
                        <span>Dados fictícios do mock oficial.</span>
                    </p>
                @endif
                <p class="mb-2 text-xs font-semibold tracking-[0.16em] text-[#edc88e] uppercase" id="dashboard-scope">{{ ! empty($professionalRankings) ? ($professionalRankings['units'][$professionalRankings['unit']] ?? 'Todas as unidades') : $scopeLabel }}</p>
                <h1 class="font-serif text-4xl leading-tight sm:text-5xl">{{ ! empty($professionalRankings) ? 'Visão estratégica' : 'Painel administrativo' }}</h1>
            </div>
            @if (! empty($professionalRankings))
                    @include('admin.dashboard-strategic-filters')
                    <div class="w-full text-xs text-[#abc0ce]">
                        @if ($professionalRankings['latest'])
                            Última atualização do recorte em {{ $professionalRankings['latest']->format('d/m/Y H:i') }}
                            @if ($professionalRankings['latest']->lt(now()->subDay()))
                                · dados desatualizados
                            @endif
                        @endif
                        @if (auth()->check())
                            <span class="ml-3">{{ auth()->user()->name }}</span>
                        @endif
                    </div>
            @else
                @include('admin.dashboard-financial-filters')
            @endif
        </header>

        <nav aria-label="Seções do painel" class="mt-6 min-w-0">
            <ul data-dashboard-tabs class="flex gap-1.5 overflow-x-auto overscroll-x-contain border-b border-[#30475b]">
                @php
                    $tabs = ['visao-geral' => 'Visão geral', 'indicadores' => 'Indicadores', 'analise-financeira' => 'Análise financeira', 'ranking-profissionais' => 'Ranking', 'cumprimento-metas' => 'Metas', 'evolucao' => 'Evolução'];
                    if (isset($financialRubrics)) {
                        $tabs = empty($professionalRankings)
                            ? ['rubricas-financeiras' => 'Rubricas financeiras'] + $tabs
                            : $tabs + ['configuracao' => 'Configuração'];
                    }
                @endphp
                @foreach ($tabs as $id => $label)
                    <li class="shrink-0">
                        <a id="aba-{{ $id }}" href="#{{ $id }}"
                            class="block whitespace-nowrap border-b-[3px] border-transparent px-4 py-3 text-sm font-bold text-[#a5bdcc] hover:text-white focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[#edc88e] aria-selected:border-[#edc88e] aria-selected:text-white motion-safe:transition-colors">
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @foreach ($analyticsNotices ?? [] as $notice)
            <div class="mt-3">@include('admin.dashboard-state', $notice)</div>
        @endforeach

        @php
            $money = fn (?int $cents) => $cents === null ? 'Indisponível' : 'R$ '.number_format($cents / 100, 2, ',', '.');
            $percentage = fn ($value) => number_format($value, 2, ',', '.').'%';
            $dashboardCharts = [
                'history' => ['id' => 'faturamento-mensal', 'title' => 'Evolução do faturamento bruto', 'detail' => $month ? $scopeLabel.' · histórico até '.$month : $scopeLabel, 'type' => 'line', 'rows' => $analytics['timeline'] ?? []],
                'composition' => ['id' => 'composicao-receitas', 'title' => 'Composição das receitas', 'detail' => $scopeLabel.' · quatro motores de receita', 'type' => 'doughnut', 'rows' => $analytics['composition']['items'] ?? []],
                'comparison' => ['id' => 'faturamento-unidades', 'title' => 'Comparativo geral entre unidades', 'detail' => $month ? 'Grupo · faturamento bruto na competência '.$month : 'Grupo · faturamento bruto', 'type' => 'bar', 'rows' => $analytics['comparison'] ?? []],
            ];
        @endphp

        @if (isset($financialRubrics) && empty($professionalRankings))
            @include('admin.dashboard-financial-rubrics')
        @endif

        @include('admin.dashboard-overview')

        <section id="indicadores" aria-label="Indicadores" class="mt-6 min-w-0 scroll-mt-5">
            @if (! empty($professionalRankings))
                <a class="mb-4 inline-block text-[#edc88e] underline" href="#ranking-profissionais" data-dashboard-tab-link>Ver indicadores por profissional</a>
            @endif
            @include('admin.dashboard-kpis', ['trackId' => 'faixa-indicadores'])
        </section>

        @include('admin.dashboard-analytics')

        <section id="evolucao" aria-labelledby="titulo-evolucao" class="mt-6 min-w-0 space-y-4 scroll-mt-5">
            @isset($analytics)
                @include('admin.dashboard-chart', ['chart' => $dashboardCharts['history']])
            @endisset
            @include('admin.dashboard-trends', ['panelId' => 'titulo-evolucao', 'summary' => false])
        </section>
        @if (isset($financialRubrics) && ! empty($professionalRankings))
            <section id="configuracao" aria-label="Configuração" class="mt-6 min-w-0 scroll-mt-5">
                @include('admin.dashboard-financial-filters')
                @include('admin.dashboard-financial-rubrics')
                @if (\Illuminate\Support\Facades\Route::has('admin.diagnostico-financeiro'))
                    <p class="mt-4"><a class="text-[#edc88e] underline" href="{{ route('admin.diagnostico-financeiro') }}">Diagnóstico financeiro</a></p>
                @endif
            </section>
        @endif
    </main>
    </div>
</body>
</html>
