<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel administrativo · Dubay</title>
    @vite('resources/css/app.css')
    @vite('resources/js/admin/dashboard.js')
</head>
<body class="min-h-screen bg-[#0b1420] font-sans text-[#f4f7fb] antialiased">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:bg-white focus:p-3 focus:text-black">
        Ir para o conteúdo
    </a>

    <header class="border-b border-[#30475b] bg-[#101d2b]">
        <div class="mx-auto flex max-w-[100rem] flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-4 sm:px-8 lg:px-10 xl:px-14">
            <span class="font-serif text-2xl tracking-[0.18em] text-[#edc88e]">DUBAY</span>
        </div>
    </header>

    <main id="conteudo" tabindex="-1" class="mx-auto min-w-0 max-w-[100rem] px-5 pt-8 pb-12 focus-visible:outline-[#edc88e] sm:px-8 sm:pt-12 lg:px-10 xl:px-14">
    @if (\Illuminate\Support\Facades\Route::has('admin.diagnostico-financeiro'))
        <p class="mb-4"><a class="text-[#edc88e] underline" href="{{ route('admin.diagnostico-financeiro') }}">Diagnóstico financeiro (dados reais)</a></p>
    @endif

        <header class="flex min-w-0 flex-wrap items-end justify-between gap-4 rounded-xl border border-[#344d5f] bg-[#162638] p-4 sm:p-5">
            <div class="min-w-0">
                @if ($simulated)
                    <p class="mb-3 inline-flex flex-wrap items-baseline gap-x-2 rounded-md border border-[#796950] bg-[#213244] px-2.5 py-1.5 text-sm text-[#c4d2dd]">
                        <strong class="text-[#edc88e]">Dados simulados</strong>
                        <span>Dados fictícios do mock oficial.</span>
                    </p>
                @endif
                <p class="mb-2 text-xs font-semibold tracking-[0.16em] text-[#edc88e] uppercase" id="dashboard-scope">{{ $scopeLabel }}</p>
                <h1 class="font-serif text-4xl leading-tight sm:text-5xl">Painel administrativo</h1>
            </div>
            @if ($months)
                <div class="w-full min-w-0 sm:w-auto sm:max-w-full">
                    <form action="{{ route('admin.dashboard') }}" method="get" data-dashboard-filters aria-busy="false"
                        class="grid items-end gap-3 sm:grid-cols-[minmax(8rem,1fr)_minmax(11rem,1fr)_auto]">
                        <div class="min-w-0">
                            <label for="month" class="mb-1.5 block text-sm font-medium text-[#c4d2dd]">Competência</label>
                            <select id="month" name="month" required
                                @if ($monthError) aria-invalid="true" aria-describedby="month-error" @endif
                                class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm tabular-nums text-white focus-visible:outline-[#edc88e]">
                                <option value="" disabled @selected($selectedMonth === null)>Selecione mês e ano</option>
                                @foreach ($months as $key => $label)
                                    <option value="{{ $key }}" @selected($key === $selectedMonth)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="unit_id" class="mb-1.5 block text-sm font-medium text-[#c4d2dd]">Unidade</label>
                            <select id="unit_id" name="unit_id"
                                @if ($unitError) aria-invalid="true" aria-describedby="unit-error" @endif
                                class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm text-white focus-visible:outline-[#edc88e]">
                                <option value="" @selected($selectedUnit === null)>Todas as unidades</option>
                                @foreach ($unitOptions as $id => $label)
                                    <option value="{{ $id }}" @selected($id === $selectedUnit)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="min-h-11 rounded-lg bg-[#edc88e] px-4 text-sm font-semibold text-[#0b1420] hover:bg-[#f6d9a9] focus-visible:outline-offset-4 focus-visible:outline-[#edc88e] disabled:cursor-wait disabled:opacity-65">Aplicar</button>
                            <a href="{{ route('admin.dashboard') }}" data-clear-filters class="inline-flex min-h-11 items-center rounded-lg border border-[#53697b] px-3 text-sm font-medium text-[#c4d2dd] hover:text-white focus-visible:outline-[#edc88e] aria-disabled:cursor-wait aria-disabled:opacity-65">Limpar filtros</a>
                        </div>
                    </form>
                    <div class="w-full text-sm text-[#edc88e]" role="status" aria-atomic="true">
                        <span aria-hidden="true" data-filter-spinner hidden>
                            <svg class="mr-1 inline-block size-4 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 3a9 9 0 1 1-9 9" stroke-linecap="round"/>
                            </svg>
                        </span><span data-filter-status></span>
                    </div>
                </div>
            @else
                @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Competência indisponível'])
            @endif
            @if ($monthError)
                <p id="month-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $monthError }}</p>
            @endif
            @if ($unitError)
                <p id="unit-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $unitError }}</p>
            @endif
            @if ($filterNotice)
                <div class="w-full">@include('admin.dashboard-state', $filterNotice)</div>
            @endif
        </header>

        <nav aria-label="Seções do painel" class="mt-6 min-w-0">
            <ul data-dashboard-tabs class="flex gap-1.5 overflow-x-auto overscroll-x-contain border-b border-[#30475b]">
                @php
                    $tabs = ['visao-geral' => 'Visão geral', 'indicadores' => 'Indicadores', 'analise-financeira' => 'Análise financeira', 'ranking-profissionais' => 'Ranking', 'cumprimento-metas' => 'Metas', 'evolucao' => 'Evolução'];
                    if (isset($financialRubrics)) {
                        $tabs = ['rubricas-financeiras' => 'Rubricas financeiras'] + $tabs;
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

        @isset($financialRubrics)
            @include('admin.dashboard-financial-rubrics')
        @endisset

        @include('admin.dashboard-overview')

        <section id="indicadores" aria-labelledby="titulo-faixa-indicadores" class="mt-6 min-w-0 scroll-mt-5">
            @include('admin.dashboard-kpis', ['trackId' => 'faixa-indicadores'])
        </section>

        @include('admin.dashboard-analytics')

        <section id="evolucao" aria-labelledby="titulo-evolucao" class="mt-6 min-w-0 space-y-4 scroll-mt-5">
            @isset($analytics)
                @include('admin.dashboard-chart', ['chart' => $dashboardCharts['history']])
            @endisset
            @include('admin.dashboard-trends', ['panelId' => 'titulo-evolucao', 'summary' => false])
        </section>
    </main>
</body>
</html>
