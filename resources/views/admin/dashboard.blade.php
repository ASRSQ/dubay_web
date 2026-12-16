<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel administrativo · Dubay</title>
    @vite('resources/css/app.css')
    @vite('resources/js/admin/dashboard.js')
    <style>
        :root {
            --dubay-blue: #082754;
            --dubay-blue-dark: #061c3c;
            --dubay-blue-light: #315887;
            --dubay-gold: #c9a45c;
            --dubay-gold-dark: #9c7836;
            --dubay-gold-light: #f0dfb8;
            --dubay-off-white: #f4f3ef;
            --dubay-white: #ffffff;
            --dubay-muted: #63738a;
            --dubay-line: #e2e5e9;
            --dubay-font-display: Georgia, 'Times New Roman', serif;
        }
        html { scroll-behavior: smooth; background: var(--dubay-off-white); }
        body { background: var(--dubay-off-white) !important; color: var(--dubay-blue-dark) !important; font-family: 'Instrument Sans', Arial, sans-serif; }
        .dubay-shell { min-height: 100vh; background: var(--dubay-off-white); }
        .dubay-sidebar { padding: 1.1rem 1.4rem; background: var(--dubay-blue); color: var(--dubay-white); }
        .dubay-brand { border-bottom: 1px solid #ffffff2a; padding-bottom: 1rem; }
        .dubay-brand p:first-child { color: var(--dubay-gold-light) !important; font-family: var(--dubay-font-display); }
        .dubay-unit-list { display: grid; gap: .45rem; }
        .dubay-unit-list a { display: block; padding: .55rem .8rem; color: #e9eef5; border: 1px solid #ffffff30; border-radius: .35rem; }
        .dubay-unit-list a:hover, .dubay-unit-list a:focus-visible { color: white; border-color: var(--dubay-gold); }
        .dubay-unit-list a[aria-current="page"] { color: var(--dubay-blue); border-color: var(--dubay-gold); background: var(--dubay-gold-light); }
        .dubay-content { width: 100%; color: var(--dubay-blue-dark); }
        .dubay-content h1, .dubay-content h2, .dubay-content h3 { color: var(--dubay-blue); }
        .dubay-content [class*="text-[#abc0ce]"], .dubay-content [class*="text-[#c4d2dd]"] { color: var(--dubay-muted) !important; }
        .dubay-content [class*="bg-[#162638]"], .dubay-content [class*="bg-[#213244]"], .dubay-content [class*="bg-[#1e3245]"] { background: var(--dubay-white) !important; }
        .dubay-content [class*="border-[#30475b]"], .dubay-content [class*="border-[#3a5264]"] { border-color: var(--dubay-line) !important; }
        .dubay-content .text-[#edc88e] { color: var(--dubay-gold-dark) !important; }
        .dubay-content .bg-[#edc88e] { background: var(--dubay-gold) !important; }
        .dubay-kpi-tile, .dubay-kpi-panel { background: var(--dubay-white); border-color: var(--dubay-line); border-radius: .45rem; box-shadow: 0 2px 8px #0827540a; }
        .dubay-kpi-tile strong { color: var(--dubay-blue); }
        .dubay-kpi-table thead { background: #edf1f6; color: var(--dubay-blue); }
        .dubay-kpi-table tbody tr { border-color: var(--dubay-line); }
        .dubay-strategic-filters select, .dubay-strategic-filters input { background: white; border-color: #cbd3de; color: var(--dubay-blue-dark); border-radius: .35rem; }
        .dubay-strategic-filters button { background: var(--dubay-gold); border-color: var(--dubay-gold); border-radius: .35rem; }
        .dubay-kpi-toggle { color: var(--dubay-blue); }
        .dubay-kpi-panel:has(input[value="table"]:checked) .dubay-kpi-bars,
        .dubay-kpi-panel:has(input[value="chart"]:checked) .dubay-kpi-scroll { display: none; }
        .dubay-kpi-bars { display: grid; gap: .7rem; }
        .dubay-kpi-bars li { display: grid; gap: .25rem; }
        .dubay-kpi-bars meter { width: 100%; height: .85rem; accent-color: var(--dubay-gold); }
        .dubay-kpi-bars meter::-webkit-meter-optimum-value { background: var(--dubay-gold); }
        .dubay-executive-hero { display:grid; grid-template-columns:minmax(0,1.3fr) minmax(16rem,.7fr); gap:1.5rem; align-items:center; padding:clamp(1.25rem,3vw,2.4rem); color:white; background:linear-gradient(120deg,var(--dubay-blue-dark),var(--dubay-blue)); border-radius:.55rem; }
        .dubay-executive-hero h2,.dubay-executive-hero p { color:white; }
        .dubay-executive-hero strong { display:block; font-size:clamp(2.4rem,6vw,4.6rem); font-variant-numeric:tabular-nums; color:var(--dubay-gold-light); line-height:1.1; }
        .dubay-executive-hero .unavailable { color:#ffffffb8; font-size:1.05rem; }
        .dubay-executive-hero .executive-label { color:var(--dubay-gold-light); font-size:.75rem; letter-spacing:.15em; text-transform:uppercase; }
        .dubay-executive-pulse { display:grid; gap:.7rem; grid-template-columns:repeat(4,minmax(0,1fr)); margin:1rem 0 1.6rem; padding:1rem 0; border-top:1px solid var(--dubay-line); border-bottom:1px solid var(--dubay-line); }
        .dubay-executive-pulse div { padding:0 .9rem; border-left:1px solid var(--dubay-line); }
        .dubay-executive-pulse div:first-child { border:0; padding-left:0; }
        .dubay-executive-pulse dt { color:var(--dubay-muted); font-size:.77rem; }
        .dubay-executive-pulse dd { margin-top:.2rem; color:var(--dubay-blue); font-size:1.2rem; font-weight:650; font-variant-numeric:tabular-nums; }
        .dubay-executive-section { margin-top:1.7rem; }
        .dubay-executive-heading { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:end; gap:.5rem; margin-bottom:.8rem; }
        .dubay-executive-heading h2 { font-family:var(--dubay-font-display); font-size:1.45rem; }
        .dubay-executive-heading p { color:var(--dubay-muted); font-size:.8rem; }
        .dubay-executive-unavailable { padding:1rem; background:#fff; border:1px solid var(--dubay-line); color:var(--dubay-muted); border-radius:.4rem; }
        .dubay-dashboard-tabs a { color:var(--dubay-blue) !important; }
        .dubay-presentation-actions { display:flex; justify-content:flex-end; gap:.5rem; margin:.8rem 0 0; }
        .dubay-presentation-actions button { padding:.55rem .8rem; border:1px solid var(--dubay-blue); border-radius:.35rem; color:var(--dubay-blue); background:white; font-size:.8rem; }
        body[data-meeting="true"] .dubay-sidebar, body[data-meeting="true"] .dubay-presentation-actions, body[data-meeting="true"] [data-dashboard-tabs], body[data-meeting="true"] .dubay-strategic-filters { display:none !important; }
        body[data-meeting="true"] .dubay-content { max-width:100rem; padding:2rem 4vw; }
        body[data-meeting="true"] .dubay-executive-hero { min-height:34vh; }
        body[data-meeting="true"] .dubay-executive-pulse dd { font-size:clamp(1.5rem,3vw,2.4rem); }
        body[data-meeting="true"] .dubay-executive-section { break-inside:avoid; margin-top:3rem; }
        @media print { .dubay-sidebar,.dubay-presentation-actions,.dubay-dashboard-tabs,.dubay-strategic-filters { display:none !important; } body { background:white !important; } }
        .dubay-dashboard-tabs a[aria-selected="true"] { border-color:var(--dubay-gold) !important; }
        @media (min-width: 64rem) {
            .dubay-shell { display: block; }
            .dubay-sidebar { position:sticky; z-index:20; top:0; display:flex; align-items:center; gap:2rem; min-height:auto; padding:.75rem 1.5rem; box-shadow:0 2px 8px #061c3c15; }
            .dubay-brand { border:0; padding:0; }
            .dubay-sidebar nav { margin:0; }
            .dubay-sidebar nav > p { display:none; }
            .dubay-unit-list { display:flex; }
        }
        @media (max-width: 63.99rem) {
            .dubay-unit-list { display: flex; flex-wrap: wrap; }
            .dubay-sidebar { display:grid; gap:.8rem; }
            .dubay-brand { border-bottom:0; }
            .dubay-executive-hero { grid-template-columns:1fr; }
            .dubay-executive-pulse { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .dubay-executive-pulse div:nth-child(3) { border-left:0; padding-left:0; }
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

        <div class="dubay-presentation-actions">
            <button type="button" data-meeting-toggle aria-pressed="false">Modo reunião</button>
            
        </div>
        <nav aria-label="Seções do painel" class="mt-6 min-w-0">
            <ul data-dashboard-tabs class="dubay-dashboard-tabs flex gap-1.5 overflow-x-auto overscroll-x-contain border-b border-[#30475b]">
                @php
                    $tabs = ! empty($professionalRankings)
                        ? ['visao-geral' => 'Visão geral', 'analise-financeira' => 'Financeiro', 'ranking-profissionais' => 'Profissionais', 'evolucao' => 'Histórico']
                        : ['visao-geral' => 'Visão geral', 'indicadores' => 'Indicadores', 'analise-financeira' => 'Financeiro', 'ranking-profissionais' => 'Ranking', 'cumprimento-metas' => 'Metas', 'evolucao' => 'Evolução'];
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
