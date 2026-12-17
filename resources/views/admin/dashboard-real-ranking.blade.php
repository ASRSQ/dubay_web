@php
    $summary = $professionalRankings['summary'] ?? [];
    $professionalRows = collect($summary)->sortBy(fn ($row) => $row['unit'].' '.$row['name'], SORT_NATURAL | SORT_FLAG_CASE);
    $format = fn ($value, $scale) => $value === null
        ? '—'
        : \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((string) $value, $scale);
    $columns = [
        'clientes_atendidos' => ['Clientes atendidos', 'quantidade'],
        'ticket_medio' => ['Ticket médio', 'centavos'],
        'profissionais_servicos_quantidade' => ['Serviços', 'quantidade'],
        'servicos_por_cliente' => ['Serviços por cliente', 'quantidade'],
        'profissionais_servicos_valor' => ['Valor em serviços', 'centavos'],
        'profissionais_produtos_quantidade' => ['Produtos', 'quantidade'],
        'profissionais_produtos_valor' => ['Valor em produtos', 'centavos'],
        'ativacoes_quantidade' => ['Ativações', 'quantidade'],
        'ativacoes_valor' => ['Valor em ativações', 'centavos'],
    ];
    $professionalRevenueChart = $professionalRows->filter(fn ($row) => isset($row['values']['profissionais_servicos_valor']))
        ->map(fn ($row) => ['label' => $row['name'], 'cents' => $row['values']['profissionais_servicos_valor'], 'color' => '#082754'])
        ->values()->all();
    $professionalTicketChart = $professionalRows->filter(fn ($row) => isset($row['values']['ticket_medio']))
        ->map(fn ($row) => ['label' => $row['name'], 'cents' => $row['values']['ticket_medio'], 'color' => '#c9a45c'])
        ->values()->all();

    $serviceByType = [];
    foreach ($professionalRankings['services'] ?? [] as $row) {
        $serviceByType[$row['item']] ??= ['quantity' => null, 'value' => null];
        foreach (['quantity', 'value'] as $measure) {
            if (($row[$measure] ?? null) !== null) {
                $serviceByType[$row['item']][$measure] = ($serviceByType[$row['item']][$measure] ?? 0) + (int) $row[$measure];
            }
        }
    }
    $serviceQuantityChart = collect($serviceByType)->filter(fn ($values) => $values['quantity'] !== null)
        ->map(fn ($values, $item) => ['label' => $item, 'cents' => $values['quantity']])->sortByDesc('cents')->take(10)->values()->all();

    $activationByType = [];
    foreach ($summary as $person) {
        foreach ($person['activations'] ?? [] as $item => $amounts) {
            $activationByType[$item] ??= ['quantity' => 0, 'has_quantity' => false];
            if (isset($amounts['quantity'])) {
                $activationByType[$item]['quantity'] += (int) $amounts['quantity'];
                $activationByType[$item]['has_quantity'] = true;
            }
        }
    }
    $activationQuantityChart = collect($activationByType)->filter(fn ($values) => $values['has_quantity'])
        ->map(fn ($values, $item) => ['label' => $item, 'cents' => $values['quantity']])->sortByDesc('cents')->values()->all();

    $selectedProfessional = $professionalRankings['professional'] ?? '';
    $goalSet = $goalEditor['applied'] ?? collect();
    $currentClients = collect($summary)->sum(fn ($row) => (int) ($row['values']['clientes_atendidos'] ?? 0));
    $currentTicketCents = $professionalRankings['ticketAverage'] ?? null;
    $currentRevenue = $currentTicketCents !== null && $currentClients > 0 ? $currentTicketCents * $currentClients : null;
    $targetRevenue = null;
    $targetTicketCents = null;
    if ($goalSet->has('clientes_atendidos') && $goalSet->has('ticket_medio')) {
        $targetRevenue = (float) $goalSet->get('clientes_atendidos')->target_value * (float) $goalSet->get('ticket_medio')->target_value * 100;
        $targetTicketCents = (float) $goalSet->get('ticket_medio')->target_value * 100;
    }
    $remainingEstimate = $targetRevenue !== null && $currentRevenue !== null ? max(0, $targetRevenue - $currentRevenue) : null;
    $targetClients = $goalSet->has('clientes_atendidos') ? (float) $goalSet->get('clientes_atendidos')->target_value : null;
    $remainingClients = $targetClients !== null ? max(0, $targetClients - $currentClients) : null;
    if ($remainingClients === null && $remainingEstimate !== null && $targetTicketCents > 0) {
        $remainingClients = (int) ceil($remainingEstimate / $targetTicketCents);
    }
    $ticketIncrease = $targetTicketCents !== null && $currentTicketCents !== null
        ? max(0, $targetTicketCents - $currentTicketCents) : null;
    $today = now('America/Fortaleza');
    $daysRemaining = $goalEditor['period'] === $today->format('Y-m')
        ? max(0, $today->daysInMonth - $today->day + 1)
        : null;
    $dailyClients = $remainingClients !== null && $daysRemaining > 0 ? (int) ceil($remainingClients / $daysRemaining) : null;
    $dailyRevenue = $remainingEstimate !== null && $daysRemaining > 0 ? $remainingEstimate / $daysRemaining : null;
    $pillarMeta = [
        'recorrencia' => ['Recorrência', 'recorrencia_participacao'],
        'extras' => ['Serviços extras', 'extras_participacao'],
        'produtos' => ['Produtos', 'produtos_participacao'],
        'avulsos' => ['Serviços avulsos', 'avulsos_participacao'],
    ];
    $pillarPlan = [];
    foreach ($pillarMeta as $key => [$label, $goalKey]) {
        $percent = $goalSet->get($goalKey)?->target_value;
        $realized = collect($professionalRankings['composition']['items'] ?? [])->firstWhere('key', $key)['cents'] ?? null;
        $pillarPlan[] = ['label' => $label, 'percent' => $percent, 'actual' => $realized,
            'target' => $remainingEstimate !== null && $percent !== null ? $remainingEstimate * (float) $percent / 100 : null];
    }
    $pillarProgressChart = [
        'labels' => array_column($pillarPlan, 'label'),
        'datasets' => [
            ['label' => 'Realizado no período', 'color' => '#082754', 'data' => array_map(fn ($pillar) => $pillar['actual'], $pillarPlan)],
            ['label' => 'Adicional estimado para a meta', 'color' => '#c9a45c', 'data' => array_map(fn ($pillar) => $pillar['target'], $pillarPlan)],
        ],
    ];
    $performanceCategories = [
        'total' => ['Total', 'receita_meta'],
        'recorrencia' => ['Recorrência', 'recorrencia_valor_meta'],
        'extras' => ['Serviços extras', 'extras_valor_meta'],
        'produtos' => ['Produtos', 'produtos_valor_meta'],
        'avulsos' => ['Serviços avulsos', 'avulsos_valor_meta'],
    ];
    $performanceCategory = request()->query('performance_category', 'total');
    if (! isset($performanceCategories[$performanceCategory])) $performanceCategory = 'total';
    $performanceView = request()->query('performance_view', 'daily');
    if (! in_array($performanceView, ['cumulative', 'daily'], true)) $performanceView = 'cumulative';
    [$performanceCategoryLabel, $performanceGoalKey] = $performanceCategories[$performanceCategory];
    $performanceTarget = $goalSet->has($performanceGoalKey)
        ? (int) round((float) $goalSet->get($performanceGoalKey)->target_value * 100)
        : null;
    $performanceTargetIsEstimate = false;
    if ($performanceCategory === 'total' && $performanceTarget === null && $targetRevenue !== null) {
        $performanceTarget = (int) round($targetRevenue);
        $performanceTargetIsEstimate = true;
    }
    $rankingUnit = $professionalRankings['unit'] ?? '';
    $dailyUnitIds = $rankingUnit !== ''
        ? [$rankingUnit]
        : array_keys($professionalRankings['units'] ?? []);
    $categoryAmounts = collect($professionalRankings['composition']['items'] ?? []);
    $categoryKey = $performanceCategory === 'recorrencia' ? 'recorrencia' : $performanceCategory;
    $categoryAmount = $performanceCategory === 'total' ? null : $categoryAmounts->firstWhere('key', $categoryKey)['cents'] ?? null;
    $estimatedPeriodCents = $performanceCategory === 'total'
        ? $currentRevenue
        : (($professionalRankings['composition']['complete'] ?? false) ? $categoryAmount : null);
    $graphPeriod = $goalEditor['period'] ?? substr($professionalRankings['from'] ?? now('America/Fortaleza')->format('Y-m-d'), 0, 7);
    $defaultWeekdays = $workdaySettings['defaultWeekdays'] ?? [1, 2, 3, 4, 5, 6];
    $unitWorkdays = [];
    foreach (($professionalRankings['professionals'] ?? []) as $professionalKey => $_label) {
        $staffUnit = explode(':', $professionalKey, 2)[0];
        $staffDays = $workdaySettings['allWeekdays'][$professionalKey] ?? $defaultWeekdays;
        $unitWorkdays[$staffUnit] = array_values(array_unique(array_merge($unitWorkdays[$staffUnit] ?? [], $staffDays)));
    }
    if ($selectedProfessional !== '') {
        $workdays = $workdaySettings['allWeekdays'][$selectedProfessional] ?? $defaultWeekdays;
    } elseif (($professionalRankings['unit'] ?? '') !== '') {
        $workdays = $unitWorkdays[$professionalRankings['unit']] ?? $defaultWeekdays;
    } else {
        $workdays = array_values(array_unique(array_merge(...array_values($unitWorkdays ?: ['default' => $defaultWeekdays]))));
    }
    $graphToday = now('America/Fortaleza')->toImmutable();
    $graphFrom = $professionalRankings['from'] ?? $graphPeriod.'-01';
    $graphTo = $professionalRankings['to'] ?? $graphPeriod.'-'.\Carbon\CarbonImmutable::parse($graphPeriod.'-01')->daysInMonth;
    $dailyGoalData = \App\Http\Controllers\Admin\DailyGoalChartData::prepare(
        $dailyFinancialObservations ?? [], $dailyUnitIds, $selectedProfessional, $performanceCategory,
        $graphPeriod, $performanceTarget, array_map('intval', $workdays), $graphToday, $graphFrom, $graphTo,
        $estimatedPeriodCents,
    );
    $revenueCumulativeData = $dailyGoalData['chartCumulative'];
    $revenueDailyData = $dailyGoalData['chartDaily'];
    $financialChart = $performanceView === 'cumulative'
        ? ['labels' => $dailyGoalData['labels'], 'indexAxis' => 'x', 'todayIndex' => $dailyGoalData['todayIndex'], 'details' => array_map(
            fn ($date, $state, $daily, $cumulative, $required) => ['date' => $date, 'state' => $state, 'daily' => $daily, 'cumulative' => $cumulative, 'requiredCumulative' => $required, 'category' => $performanceCategoryLabel],
            $dailyGoalData['dates'], $dailyGoalData['states'], $dailyGoalData['chartDaily'], $dailyGoalData['chartCumulative'], $dailyGoalData['requiredCumulative'],
        ), 'datasets' => [
            ['type' => 'bar', 'label' => $dailyGoalData['chartIsEstimated'] ? 'Acumulado estimado por dias úteis' : 'Recebimentos acumulados observados', 'color' => '#082754', 'data' => $revenueCumulativeData, 'maxBarThickness' => 38],
            ['type' => 'line', 'label' => 'Meta acumulada planejada', 'color' => '#7d8da1', 'data' => $dailyGoalData['plannedCumulative'], 'borderDash' => [6, 5], 'pointRadius' => 0],
            ['type' => 'bar', 'label' => 'Necessário acumulado até o fim do mês', 'color' => '#C3A369', 'data' => $dailyGoalData['requiredCumulative'], 'maxBarThickness' => 38],
        ]]
        : ['labels' => $dailyGoalData['labels'], 'indexAxis' => 'x', 'todayIndex' => $dailyGoalData['todayIndex'], 'details' => array_map(
            fn ($date, $state, $daily, $required) => ['date' => $date, 'state' => $state, 'daily' => $daily, 'requiredDaily' => $required, 'cumulative' => null, 'category' => $performanceCategoryLabel],
            $dailyGoalData['dates'], $dailyGoalData['states'], $dailyGoalData['chartDaily'], $dailyGoalData['dailyMetaLine'],
        ), 'datasets' => [
            ['type' => 'bar', 'label' => $dailyGoalData['chartIsEstimated'] ? 'Média estimada por dia útil' : 'Recebimento diário observado', 'color' => '#082754', 'data' => $revenueDailyData, 'maxBarThickness' => 38],
            ['type' => 'bar', 'label' => 'A fazer por dia útil restante', 'color' => '#C3A369', 'data' => $dailyGoalData['dailyMetaLine'], 'maxBarThickness' => 38],
        ]];

    $ticketTargetCents = $goalSet->has('ticket_medio') ? (int) round((float) $goalSet->get('ticket_medio')->target_value * 100) : null;
    $ticketDailyContribution = null;
    if ($performanceCategory !== 'total') {
        $ticketDailyContribution = $selectedProfessional !== '' && $categoryAmount !== null && $currentClients > 0
            ? (int) round($categoryAmount / $currentClients) : null;
        $pillarClients = $goalSet->get('clientes_atendidos')?->target_value;
        $pillarGoalCents = $goalSet->get($performanceGoalKey)?->target_value;
        $ticketTargetCents = $pillarClients > 0 && $pillarGoalCents !== null
            ? (int) round((float) $pillarGoalCents * 100 / (float) $pillarClients)
            : null;
    }
    $ticketDailySeries = array_fill(0, count($dailyGoalData['labels']), null);
    $ticketCumulativeSeries = array_fill(0, count($dailyGoalData['labels']), null);
    $ticketChart = ['labels' => $dailyGoalData['labels'], 'emptyMessage' => 'Aguardando série diária de clientes e receita', 'details' => array_map(
        fn ($date, $state) => ['date' => $date, 'state' => $state, 'category' => $performanceCategoryLabel],
        $dailyGoalData['dates'], $dailyGoalData['states'],
    ), 'datasets' => [
        ['type' => 'bar', 'label' => 'Ticket por dia', 'color' => '#082754', 'data' => $ticketDailySeries, 'pointRadius' => 0],
        ['label' => 'Ticket acumulado', 'color' => '#48627f', 'data' => $ticketCumulativeSeries, 'pointRadius' => 0],
        ['label' => 'Meta de ticket', 'color' => '#c3a369', 'data' => array_fill(0, count($dailyGoalData['labels']), $ticketTargetCents), 'borderDash' => [7, 4], 'pointRadius' => 0],
    ]];
    $currentTicketContribution = $performanceCategory === 'total' ? $currentTicketCents : $ticketDailyContribution;
    $ticketDifference = $ticketTargetCents !== null && $currentTicketContribution !== null
        ? $ticketTargetCents - $currentTicketContribution : null;
    $ticketIncreasePercent = $ticketDifference !== null && $ticketDifference > 0 && $currentTicketContribution > 0
        ? $ticketDifference / $currentTicketContribution * 100 : null;
@endphp

@component('admin.dashboard-panel', [
    'id' => 'titulo-profissionais',
    'title' => 'Desempenho dos profissionais',
    'detail' => 'Indicadores individuais no período selecionado',
])
    @if (empty($professionalRankings))
        @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Os dados dos profissionais estão indisponíveis.'])
    @else
    <form action="{{ route('admin.dashboard') }}#profissionais" method="get" class="grid gap-3 md:grid-cols-4 xl:grid-cols-7" aria-label="Filtros de profissional e período">
        @foreach (request()->only(['month', 'from', 'to', 'indicator_id']) as $field => $value)
            @if (is_string($value))
                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
            @endif
        @endforeach
        @if ($professionalRankings['unit'] !== '')
            <input type="hidden" name="unit_id" value="{{ $professionalRankings['unit'] }}">
        @endif
        <label class="min-w-0 text-sm font-medium text-[#c4d2dd]" for="professional-id">Profissional
            <select class="mt-1 min-h-11 w-full rounded-lg border border-[#d3d9e2] bg-white px-3 text-sm text-[#082754] focus:border-[#c9a45c] focus:outline-none focus:ring-2 focus:ring-[#c9a45c]/30" id="professional-id" name="professional_id">
                <option class="bg-white text-[#082754]" value="">Todos os profissionais</option>
                @foreach ($professionalRankings['professionals'] as $id => $name)
                    <option class="bg-white text-[#082754]" value="{{ $id }}" @selected($id === $professionalRankings['professional'])>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="min-w-0 text-sm font-medium text-[#c4d2dd]" for="professional-date-from">De
            <input class="mt-1 min-h-11 w-full rounded-lg border border-[#d3d9e2] bg-white px-3 text-sm text-[#082754] [color-scheme:light] focus:border-[#c9a45c] focus:outline-none focus:ring-2 focus:ring-[#c9a45c]/30" id="professional-date-from" name="date_from" type="date" value="{{ $professionalRankings['from'] ?? $graphFrom }}">
        </label>
        <label class="min-w-0 text-sm font-medium text-[#c4d2dd]" for="professional-date-to">Até
            <input class="mt-1 min-h-11 w-full rounded-lg border border-[#d3d9e2] bg-white px-3 text-sm text-[#082754] [color-scheme:light] focus:border-[#c9a45c] focus:outline-none focus:ring-2 focus:ring-[#c9a45c]/30" id="professional-date-to" name="date_to" type="date" value="{{ $professionalRankings['to'] ?? $graphTo }}">
        </label>
        <label class="min-w-0 text-sm font-medium text-[#c4d2dd]" for="performance-goal-period">Período da meta
            <input id="performance-goal-period" name="goal_period" type="month" value="{{ $graphPeriod }}" class="mt-1 min-h-11 w-full rounded-lg border border-[#d3d9e2] bg-white px-3 text-[#082754] [color-scheme:light]">
        </label>
        <label class="min-w-0 text-sm font-medium text-[#c4d2dd]" for="performance-category">Categoria financeira
            <select id="performance-category" name="performance_category" class="mt-1 min-h-11 w-full rounded-lg border border-[#d3d9e2] bg-white px-3 text-[#082754]">
                @foreach ($performanceCategories as $key => [$label])<option value="{{ $key }}" @selected($performanceCategory === $key)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <label class="min-w-0 text-sm font-medium text-[#c4d2dd]" for="performance-view">Visão das barras
            <select id="performance-view" name="performance_view" class="mt-1 min-h-11 w-full rounded-lg border border-[#d3d9e2] bg-white px-3 text-[#082754]"><option value="cumulative" @selected($performanceView === 'cumulative')>Acumulada</option><option value="daily" @selected($performanceView === 'daily')>Diária</option></select>
        </label>
        <div class="flex items-end gap-3">
            <button type="submit" class="min-h-11 rounded-lg bg-[#edc88e] px-4 text-sm font-semibold text-[#0b1420]">Aplicar</button>
            <a class="pb-3 text-sm text-[#edc88e] underline" href="{{ route('admin.dashboard', array_filter(['unit_id' => ($professionalRankings['unit'] ?? '') ?: null, 'date_from' => $professionalRankings['from'] ?? null, 'date_to' => $professionalRankings['to'] ?? null])) }}#profissionais">Todos</a>
        </div>
    </form>

    @if ($professionalRankings['calendarError'])
        <p class="text-sm text-red-300" role="alert">{{ $professionalRankings['calendarError'] }}</p>
    @endif

    @if (empty($summary))
        @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Não há dados de profissionais para o período e a unidade selecionados.'])
    @else
        @if ($selectedProfessional !== '')
            <section class="my-5 grid gap-4 lg:grid-cols-2" aria-label="Composição e metas do profissional">
                <article class="rounded-lg border border-[#dce2e8] bg-white p-4">
                    <h3 class="font-semibold text-[#082754]">Motores de faturamento · profissional</h3>
                    <p class="mb-3 text-xs text-[#63738a]">Valores dos rankings AppBarber; não representam faturamento conciliado.</p>
                    @php
                        $individualMix = collect($professionalRankings['composition']['items'] ?? [])->filter(fn ($item) => $item['cents'] > 0)->map(fn ($item) => ['label' => $item['label'], 'cents' => $item['cents']])->values()->all();
                    @endphp
                    @if ($individualMix)
                        <div style="height:250px"><canvas role="img" aria-label="Motores de faturamento do profissional" data-chart-type="doughnut" data-chart-legend="true" data-chart="{{ Js::encode($individualMix) }}"></canvas></div>
                    @else
                        <p class="text-sm text-[#63738a]">Sem dados de composição para o período.</p>
                    @endif
                </article>
                <article class="rounded-lg border border-[#dce2e8] bg-white p-4">
                    <h3 class="font-semibold text-[#082754]">Composição estratégica · profissional</h3>
                    <div class="mt-4 grid gap-3">
                        @foreach ($pillarPlan as $pillar)
                            @php
                                $actualPercent = collect($professionalRankings['composition']['items'] ?? [])->firstWhere('label', $pillar['label'])['percent'] ?? null;
                            @endphp
                            <div class="grid grid-cols-[7rem_1fr_auto] items-center gap-2 text-sm"><span>{{ $pillar['label'] }}</span><div class="h-2 rounded bg-[#edf1f6]"><i class="block h-2 rounded bg-[#082754]" style="width:{{ min(100, $actualPercent ?? 0) }}%"></i></div><strong>{{ $actualPercent === null ? '—' : number_format($actualPercent, 1, ',', '.').'%' }} <small class="text-[#63738a]">/ {{ $pillar['percent'] === null ? 'sem meta' : number_format((float) $pillar['percent'], 1, ',', '.').'%' }}</small>@if ($actualPercent !== null && $pillar['percent'] !== null)<small class="mt-1 block text-xs font-normal text-[#63738a]">@if ((float) $actualPercent < (float) $pillar['percent']) Faltam {{ number_format((float) $pillar['percent'] - (float) $actualPercent, 1, ',', '.') }} p.p.@elseif ((float) $actualPercent > (float) $pillar['percent']) {{ number_format((float) $actualPercent - (float) $pillar['percent'], 1, ',', '.') }} p.p. acima da meta @else Meta alcançada @endif</small>@endif</strong></div>
                        @endforeach
                    </div>
                </article>
            </section>
            @if ($remainingEstimate !== null && collect($pillarPlan)->contains(fn ($pillar) => $pillar['target'] !== null))
                <section class="my-5 rounded-lg border border-[#dce2e8] bg-white p-4" aria-label="Realizado e adicional necessário por pilar">
                    <h3 class="font-semibold text-[#082754]">Realizado e adicional estimado por pilar</h3>
                    <p class="mb-3 text-xs text-[#63738a]">Passe o cursor sobre as barras ou use a legenda para alternar as séries. O adicional é estimado a partir da meta restante e dos percentuais cadastrados.</p>
                    <div class="h-72"><canvas role="img" aria-label="Realizado e valor adicional estimado para cada pilar" data-chart-type="bar" data-chart="{{ Js::encode($pillarProgressChart) }}"></canvas></div>
                </section>
            @endif
            <section class="my-5 rounded-lg border border-[#dce2e8] bg-white p-4" aria-label="Ritmo para alcançar as metas do profissional">
                <h3 class="font-semibold text-[#082754]">Ritmo para alcançar a meta · {{ $professionalRankings['summary'][$selectedProfessional]['name'] ?? 'profissional' }}</h3>
                <p class="mt-1 text-xs text-[#63738a]">Estimativa dinâmica para o escopo e período selecionados, calculada com os dados realizados e as metas cadastradas.</p>
                @if ($targetRevenue !== null && $currentRevenue !== null)
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded bg-[#f4f3ef] p-3"><small class="text-[#63738a]">Meta estimada</small><strong class="block text-[#082754]">R$ {{ number_format($targetRevenue / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded bg-[#f4f3ef] p-3"><small class="text-[#63738a]">Realizado estimado</small><strong class="block text-[#082754]">R$ {{ number_format($currentRevenue / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded bg-[#f4f3ef] p-3"><small class="text-[#63738a]">Restante estimado</small><strong class="block text-[#082754]">R$ {{ number_format($remainingEstimate / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded bg-[#f4f3ef] p-3"><small class="text-[#63738a]">Clientes para a meta</small><strong class="block text-[#082754]">{{ $remainingClients === null ? '—' : number_format($remainingClients, 0, ',', '.') }}</strong></div>
                    </div>
                    <p class="mt-3 text-sm text-[#082754]">
                        @if ($remainingEstimate <= 0)
                            Meta estimada alcançada.
                        @elseif ($dailyClients !== null)
                            Ritmo necessário: cerca de {{ number_format($dailyClients, 0, ',', '.') }} clientes por dia
                            @if ($dailyRevenue !== null) (R$ {{ number_format($dailyRevenue / 100, 2, ',', '.') }} em receita estimada/dia) @endif
                            até o fim do mês.
                        @else
                            Faltam {{ number_format($remainingClients ?? 0, 0, ',', '.') }} clientes para a meta estimada neste período.
                        @endif
                        @if ($ticketIncrease !== null && $ticketIncrease > 0)
                            O ticket médio precisa aumentar mais R$ {{ number_format($ticketIncrease / 100, 2, ',', '.') }} para alcançar o alvo.
                        @endif
                    </p>
                @else
                    <p class="mt-3 text-sm text-[#63738a]">Cadastre metas de clientes e ticket médio para calcular o ritmo necessário.</p>
                @endif
            </section>
            <section class="my-5 grid gap-3 sm:grid-cols-2" aria-label="Metas individuais cadastradas">
                <article class="rounded-lg border border-[#dce2e8] bg-white p-4"><h3 class="font-semibold text-[#082754]">Clientes atendidos</h3><p class="mt-2 text-sm text-[#63738a]">Realizado: <strong class="text-[#082754]">{{ number_format($currentClients, 0, ',', '.') }}</strong> · Meta: <strong class="text-[#082754]">{{ $goalSet->has('clientes_atendidos') ? number_format((float) $goalSet->get('clientes_atendidos')->target_value, 0, ',', '.') : 'não cadastrada' }}</strong></p></article>
                <article class="rounded-lg border border-[#dce2e8] bg-white p-4"><h3 class="font-semibold text-[#082754]">Ticket médio</h3><p class="mt-2 text-sm text-[#63738a]">Realizado: <strong class="text-[#082754]">{{ $currentTicketCents === null ? 'indisponível' : 'R$ '.number_format($currentTicketCents / 100, 2, ',', '.') }}</strong> · Meta: <strong class="text-[#082754]">{{ $goalSet->has('ticket_medio') ? 'R$ '.number_format((float) $goalSet->get('ticket_medio')->target_value, 2, ',', '.') : 'não cadastrada' }}</strong></p></article>
            </section>
            <section class="my-5 rounded-lg border border-[#dce2e8] bg-white p-4" aria-label="Plano para alcançar a meta por pilar">
                <h3 class="font-semibold text-[#082754]">Plano estimado para alcançar a meta</h3>
                <p class="text-xs text-[#63738a]">A diferença é distribuída pelos percentuais cadastrados para cada pilar. Estimativa baseada em ticket médio e clientes, não é faturamento confirmado.</p>
                @if ($remainingEstimate !== null)
                    <p class="my-2 text-sm text-[#082754]">Falta estimada: <strong>R$ {{ number_format($remainingEstimate / 100, 2, ',', '.') }}</strong></p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($pillarPlan as $pillar)
                            <div class="rounded bg-[#f4f3ef] p-3 text-sm">{{ $pillar['label'] }} · {{ $pillar['percent'] === null ? 'meta não definida' : number_format((float) $pillar['percent'], 1, ',', '.').'%' }}<strong class="block text-[#082754]">{{ $pillar['target'] === null ? 'Sem cálculo' : 'R$ '.number_format($pillar['target'] / 100, 2, ',', '.') }}</strong><small class="text-[#63738a]">Realizado por pilar: {{ $pillar['actual'] === null ? 'indisponível' : 'R$ '.number_format($pillar['actual'] / 100, 2, ',', '.') }}</small></div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-sm text-[#63738a]">Cadastre metas de clientes e ticket médio, e selecione um mês com dados, para calcular o valor restante.</p>
                @endif
            </section>
        @endif
            <section class="my-5 space-y-5" aria-label="Acompanhamento diário de metas">
                <article class="w-full rounded-lg border border-[#dce2e8] bg-white p-4 shadow-sm" aria-labelledby="daily-financial-title">
                    <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 id="daily-financial-title" class="font-semibold text-[#082754]">Evolução financeira e esforço para a meta · {{ $professionalRankings['unit'] ? ($professionalRankings['units'][$professionalRankings['unit']] ?? 'unidade') : 'visão consolidada' }} · {{ $selectedProfessional !== '' ? ($professionalRankings['summary'][$selectedProfessional]['name'] ?? 'profissional') : 'unidade' }} · {{ $performanceCategoryLabel }}</h3><p class="mt-1 text-xs text-[#63738a]">Período consultado: {{ \Carbon\CarbonImmutable::parse($graphFrom)->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($graphTo)->format('d/m/Y') }} · Meta: {{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $graphPeriod)->format('m/Y') }} · Fonte diária: recebimentos brutos AppBarber, quando disponíveis.</p></div><span class="rounded-full bg-[#f7f4ed] px-3 py-1 text-xs font-medium text-[#6f5930]">{{ $dailyGoalData['chartIsEstimated'] ? 'Média diária estimada' : ($selectedProfessional !== '' ? 'Série diária individual indisponível' : ($performanceCategory === 'total' ? 'Fonte diária por unidade' : 'Pilar sem série diária')) }}</span></div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">{{ $dailyGoalData['chartIsEstimated'] ? ($performanceCategory === 'total' ? 'Total estimado' : 'Total do ranking') : 'Recebimentos observados' }}</small><strong class="mt-1 block text-[#082754]">{{ $dailyGoalData['referenceCents'] === null ? 'Não disponível' : 'R$ '.number_format($dailyGoalData['referenceCents'] / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">{{ $performanceTargetIsEstimate ? 'Meta total estimada' : 'Meta financeira' }}</small><strong class="mt-1 block text-[#082754]">{{ $dailyGoalData['targetCents'] === null ? 'Não configurada' : 'R$ '.number_format($dailyGoalData['targetCents'] / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">{{ $dailyGoalData['chartIsEstimated'] ? 'Atingimento estimado' : 'Atingimento' }}</small><strong class="mt-1 block text-[#082754]">{{ $dailyGoalData['referenceCents'] !== null && $dailyGoalData['targetCents'] > 0 ? number_format($dailyGoalData['referenceCents'] / $dailyGoalData['targetCents'] * 100, 1, ',', '.').'%' : '—' }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Saldo restante</small><strong class="mt-1 block text-[#082754]">{{ $dailyGoalData['remainingCents'] === null ? '—' : 'R$ '.number_format($dailyGoalData['remainingCents'] / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Dias de trabalho restantes</small><strong class="mt-1 block text-[#082754]">{{ $dailyGoalData['remainingWorkdays'] ?? '—' }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Necessário por dia</small><strong class="mt-1 block text-[#082754]">{{ $dailyGoalData['requiredDailyCents'] === null ? '—' : 'R$ '.number_format($dailyGoalData['requiredDailyCents'] / 100, 2, ',', '.') }}</strong></div>
                    </div>
                    <p class="my-3 text-sm text-[#082754]">
                        @if ($dailyGoalData['chartIsEstimated'])
                            O total de R$ {{ number_format(($dailyGoalData['referenceCents'] ?? 0) / 100, 2, ',', '.') }} foi dividido por {{ $dailyGoalData['elapsedWorkdays'] }} dias úteis transcorridos: média de R$ {{ number_format(($dailyGoalData['estimatedDailyAverageCents'] ?? 0) / 100, 2, ',', '.') }} por dia. É uma distribuição estimada, não uma série de valores registrados por data.
                            @if ($dailyGoalData['goalReached']) A meta estimada foi alcançada; confirme o resultado nos recebimentos conciliados.
                            @elseif ($dailyGoalData['requiredDailyCents'] !== null) Para alcançar a meta, são necessários R$ {{ number_format($dailyGoalData['requiredDailyCents'] / 100, 2, ',', '.') }} por dia útil restante.
                            @endif
                        @elseif ($selectedProfessional !== '')
                            A exportação atual não contém recebimentos diários atribuídos a profissionais; os valores da unidade não são usados como substitutos.
                        @elseif ($performanceCategory !== 'total')
                            A fonte financeira diária não discrimina os pilares. Cadastre a meta financeira deste pilar; a série só será preenchida quando houver dados diários classificados.
                        @elseif ($dailyGoalData['hasCoverageGap'])
                            Há lacunas na cobertura diária do período. O gráfico mantém os dias sem valor como lacunas e suspende o cálculo de saldo e ritmo para evitar uma projeção baseada em acumulado incompleto.
                        @elseif ($dailyGoalData['goalReached'] && $dailyGoalData['chartIsEstimated'])
                            A estimativa atual alcança a meta; confirme o valor nos recebimentos conciliados.
                        @elseif ($dailyGoalData['goalReached'])
                            Meta alcançada com os recebimentos observados.
                        @elseif ($dailyGoalData['requiredDailyCents'] !== null)
                            Esforço necessário: R$ {{ number_format($dailyGoalData['requiredDailyCents'] / 100, 2, ',', '.') }} por dia de trabalho restante. A linha dourada representa o ritmo para a meta, não uma previsão garantida.
                        @elseif ($performanceTargetIsEstimate)
                            A meta exibida é uma estimativa calculada a partir das metas de clientes e ticket médio.
                        @else
                            A linha dourada aparece quando houver meta financeira configurada e base diária válida.
                        @endif
                    </p>
                    <div class="w-full" style="height:360px"><canvas role="img" aria-label="Gráfico de barras da evolução financeira diária e meta" data-chart-type="bar" data-chart-scale="centavos" data-chart="{{ Js::encode($financialChart) }}"></canvas></div>
                    <p class="mt-2 text-xs text-[#63738a]">
                        @if ($dailyGoalData['chartIsEstimated'])
                            As barras distribuem o total igualmente pelos {{ $dailyGoalData['elapsedWorkdays'] }} dias úteis transcorridos; mostram uma média estimada, não valores reais por dia.
                            @if ($performanceCategory === 'total')
                                O valor do período é estimado por clientes × ticket médio e não está conciliado.
                                @if ($performanceTargetIsEstimate) A meta também é estimada por clientes-alvo × ticket médio-alvo.
                                @elseif ($dailyGoalData['targetCents'] !== null) A meta é o valor financeiro cadastrado.
                                @else Não há meta financeira configurada.
                                @endif
                            @else
                                O total vem dos rankings AppBarber e não está conciliado.
                            @endif
                        @elseif ($dailyGoalData['lastObservedDate'])
                            Último dia com recebimento observado: {{ \Carbon\CarbonImmutable::parse($dailyGoalData['lastObservedDate'])->format('d/m/Y') }}. O recebimento bruto ainda não equivale a faturamento conciliado.
                        @else
                            Não há valor diário nem total agregado suficiente para estimar as barras neste recorte.
                        @endif
                    </p>
                </article>

                <article class="w-full rounded-lg border border-[#dce2e8] bg-white p-4 shadow-sm" aria-labelledby="daily-ticket-title">
                    <div><h3 id="daily-ticket-title" class="font-semibold text-[#082754]">Evolução do ticket médio · {{ $performanceCategoryLabel }}</h3><p class="mt-1 text-xs text-[#63738a]">O ticket do período usa o ranking agregado do AppBarber. A série diária exige receita e cliente único por dia, ainda indisponíveis na exportação.</p></div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Ticket atual no período</small><strong class="mt-1 block text-[#082754]">{{ $currentTicketContribution === null ? 'Indisponível' : 'R$ '.number_format($currentTicketContribution / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Ticket alvo</small><strong class="mt-1 block text-[#082754]">{{ $ticketTargetCents === null ? 'Não configurado' : 'R$ '.number_format($ticketTargetCents / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Diferença para o alvo</small><strong class="mt-1 block text-[#082754]">{{ $ticketDifference === null ? '—' : ($ticketDifference >= 0 ? '+' : '−').' R$ '.number_format(abs($ticketDifference) / 100, 2, ',', '.') }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Aumento necessário</small><strong class="mt-1 block text-[#082754]">{{ $ticketIncreasePercent === null ? '—' : number_format($ticketIncreasePercent, 1, ',', '.').'%' }}</strong></div>
                        <div class="rounded-md bg-[#f5f7fa] p-3"><small class="text-xs text-[#63738a]">Clientes restantes previstos</small><strong class="mt-1 block text-[#082754]">Não estimado</strong></div>
                    </div>
                    @if ($performanceCategory !== 'total' && $ticketDailyContribution !== null)
                        <p class="mt-3 text-sm text-[#63738a]">Contribuição do pilar ao ticket geral no período: R$ {{ number_format($ticketDailyContribution / 100, 2, ',', '.') }} por cliente único. Não representa ticket exclusivo de compradores do pilar.</p>
                    @endif
                    <div class="mt-3 w-full" style="height:360px"><canvas role="img" aria-label="Evolução diária do ticket médio, meta e acumulado" data-chart-type="line" data-chart-scale="centavos" data-chart="{{ Js::encode($ticketChart) }}"></canvas></div>
                    <p class="mt-2 text-xs text-[#63738a]">Sem contagem diária de clientes únicos, as séries diária e acumulada permanecem vazias; a meta horizontal aparece quando cadastrada. Agendamentos não são usados como substitutos de clientes.</p>
                </article>
            </section>
        <div class="grid min-w-0 gap-4 lg:grid-cols-2" aria-label="Gráficos dos profissionais">
            @foreach ([['Valor em serviços por profissional', $professionalRevenueChart, 'centavos'], ['Ticket médio por profissional', $professionalTicketChart, 'centavos'], ['Serviços mais realizados', $serviceQuantityChart, 'quantidade'], ['Ativações por tipo', $activationQuantityChart, 'quantidade']] as [$title, $rows, $scale])
                @if ($rows)
                    <article class="min-w-0 rounded-lg border border-[#dce2e8] bg-white p-4 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-[#082754]">{{ $title }}</h3>
                        <div class="min-w-0" style="height: {{ max(180, count($rows) * 42) }}px">
                            <canvas role="img" aria-label="{{ $title }}" data-chart-type="bar" data-chart-scale="{{ $scale }}" data-chart="{{ Js::encode($rows) }}"></canvas>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>

        <div class="dubay-kpi-scroll" role="region" aria-label="Indicadores dos profissionais" tabindex="0">
            <table class="dubay-kpi-table min-w-[72rem]">
                <thead><tr>
                    <th scope="col">Profissional</th>
                    @foreach ($columns as [$label])
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($professionalRows as $row)
                        <tr data-professional-data>
                            <th scope="row">{{ $row['name'] }}<small>{{ $row['unit'] }}</small></th>
                            @foreach ($columns as $key => [$label, $scale])
                                @php
                                    $value = $key === 'servicos_por_cliente'
                                        ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::servicesPerClient(
                                            $row['values']['profissionais_servicos_quantidade'] ?? null,
                                            $row['values']['clientes_atendidos'] ?? null,
                                        )
                                        : ($row['values'][$key] ?? null);
                                @endphp
                                <td>{{ $format($value, $scale) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.dashboard-service-detail')
    @endif
    @endif
@endcomponent
