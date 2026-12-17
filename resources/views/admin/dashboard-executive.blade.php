@php
    $summary = $unitRankings['summary'];
    $money = fn ($cents) => is_numeric($cents) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((int) $cents, 'centavos') : 'Indisponível';
    $sumMetric = function (string $metric) use ($summary) {
        $values = array_filter(array_column(array_column($summary, 'values'), $metric), fn ($value) => $value !== null);
        return $values === [] ? null : array_sum($values);
    };
    $clients = $sumMetric('clientes_atendidos');
    $ticket = $unitRankings['ticketAverage'];
    $services = $sumMetric('profissionais_servicos_quantidade');
    $products = $sumMetric('profissionais_produtos_valor');
    $activationCount = $sumMetric('ativacoes_quantidade');
    $activationValue = $sumMetric('ativacoes_valor');
    $composition = $unitRankings['composition'];
    $mixColors = ['recorrencia' => '#082754', 'extras' => '#C3A369', 'produtos' => '#AFBCCB', 'avulsos' => '#53769F', 'outros' => '#D9DEE5'];
    $compositionItems = array_map(fn ($item) => $item + ['color' => $mixColors[$item['key']] ?? '#D9DEE5'], $composition['items']);
    $compositionChart = array_values(array_filter($compositionItems, fn ($item) => $item['cents'] > 0));
    $mixGoalKeys = ['recorrencia' => 'recorrencia_participacao', 'extras' => 'extras_participacao', 'produtos' => 'produtos_participacao', 'avulsos' => 'avulsos_participacao'];
    $unitGoals = $goalEditor['unitApplied'] ?? collect();
    $mixTargets = [];
    foreach ($mixGoalKeys as $key => $metric) {
        $mixTargets[$key] = isset($goalEditor['unitApplied']) ? $goalEditor['unitApplied']->get($metric)?->target_value : null;
    }
    $mixCenterTotal = $composition['total'] >= 100000 ? 'R$ '.number_format($composition['total'] / 100000, 1, ',', '.').' mil' : $money($composition['total']);
@endphp

<header class="dubay-overview-title">
    <div><p>UNIDADE SELECIONADA</p><h2>{{ $unitRankings['unit'] === '' ? 'Visão consolidada' : $unitRankings['units'][$unitRankings['unit']] }}</h2></div>
    <div class="dubay-overview-period-block">
        <div class="dubay-overview-period">Atualizado {{ $unitRankings['latest']?->format('d/m/Y H:i') ?? 'indisponível' }}</div>
        @include('admin.dashboard-strategic-filters')
        @if ($unitRankings['calendarError'])
            <p class="text-sm text-red-700" role="alert">{{ $unitRankings['calendarError'] }}</p>
        @endif
    </div>
</header>

<section class="dubay-overview-kpis" aria-label="Desempenho da unidade">
    <article class="dubay-overview-revenue"><span>FATURAMENTO REALIZADO</span><strong>Indisponível</strong><small>Recebimentos e comandas ainda não conciliados.</small></article>
    <article><span>Clientes atendidos</span><strong>{{ $clients === null ? 'Indisponível' : number_format($clients, 0, ',', '.') }}</strong><small>Meta da unidade: {{ $unitGoals->has('clientes_atendidos') ? number_format((float) $unitGoals->get('clientes_atendidos')->target_value, 0, ',', '.') : 'não cadastrada' }}</small></article>
    <article><span>Ticket médio</span><strong>{{ $ticket === null ? 'Indisponível' : $money($ticket) }}</strong><small>Meta da unidade: {{ $unitGoals->has('ticket_medio') ? 'R$ '.number_format((float) $unitGoals->get('ticket_medio')->target_value, 2, ',', '.') : 'não cadastrada' }} · média ponderada pelos clientes informados por profissional.</small></article>
    <article><span>Serviços realizados</span><strong>{{ $services === null ? 'Indisponível' : number_format($services, 0, ',', '.') }}</strong></article>
</section>

<section class="dubay-overview-grid" aria-label="Composição e estratégia">
    <article class="dubay-overview-card">
        <h3>Motores de faturamento</h3><p>Composição dos valores informados no período</p>
        @if ($compositionChart)
            <div class="dubay-mix-visual">
                <div class="dubay-mix-donut">
                    <canvas role="img" aria-label="Composição dos valores por categoria" data-chart-type="doughnut" data-chart-legend="false" data-chart="{{ Js::encode($compositionChart) }}"></canvas>
                    <div><small>SOMA NO PERÍODO</small><strong>{{ $mixCenterTotal }}</strong><small>Serviços e produtos</small></div>
                </div>
                <ul class="dubay-mix-legend">
                    @foreach ($compositionItems as $item)
                        @if ($item['cents'] > 0)
                            <li><i style="background:{{ $item['color'] }}"></i><span>{{ $item['label'] }}</span><strong>{{ $money($item['cents']) }}</strong><small>{{ number_format($item['percent'], 1, ',', '.') }}%</small></li>
                        @endif
                    @endforeach
                </ul>
            </div>
            <p class="dubay-mix-note">Valores informados para serviços e produtos. A conciliação com recebimentos e comandas ainda está pendente.</p>
        @else
            <div class="dubay-overview-unavailable"><span class="dubay-neutral-donut" aria-hidden="true"></span><span>Sem valores para este período.</span></div>
        @endif
    </article>
    <article class="dubay-overview-card">
        <h3>Composição estratégica</h3><p>Participação atual por categoria</p>
        <div class="dubay-mix-bars">
            @foreach ($compositionItems as $item)
                @if ($item['key'] !== 'outros')
                    @php
                        $target = $mixTargets[$item['key']] ?? null;
                    @endphp
                    <div class="dubay-mix-bar-row"><button type="button" class="text-left text-[#63738a] underline decoration-dotted underline-offset-2" data-composition-pillar="{{ $item['key'] }}" aria-controls="composition-professionals-{{ $item['key'] }}" aria-expanded="false">{{ $item['label'] }}</button><div><i style="width:{{ min(100, $item['percent'] ?? 0) }}%;background:{{ $item['color'] }}"></i>@if ($target !== null)<b style="left:{{ min(100, (float) $target) }}%" title="Meta {{ number_format((float) $target, 1, ',', '.') }}%"></b>@endif</div><strong>{{ $item['percent'] === null ? '—' : number_format($item['percent'], 1, ',', '.').'%' }}</strong><small>{{ $target === null ? 'Sem meta' : 'Meta '.number_format((float) $target, 1, ',', '.').'%' }}@if ($target !== null && $item['percent'] !== null)<span class="block mt-1 text-[.56rem] font-normal text-[#63738a]">@if ((float) $item['percent'] < (float) $target) Faltam {{ number_format((float) $target - (float) $item['percent'], 1, ',', '.') }} p.p.@elseif ((float) $item['percent'] > (float) $target) +{{ number_format((float) $item['percent'] - (float) $target, 1, ',', '.') }} p.p. @else Meta alcançada @endif</span>@endif</small></div>
                @endif
            @endforeach
        </div>
        @foreach (['recorrencia' => 'Recorrência', 'extras' => 'Serviços extras', 'produtos' => 'Produtos', 'avulsos' => 'Serviços avulsos'] as $pillarKey => $pillarLabel)
            @php
                $pillarRows = $unitRankings['professionalComposition'][$pillarKey] ?? [];
            @endphp
            <div id="composition-professionals-{{ $pillarKey }}" class="mt-4 hidden rounded-md border border-[#e2e5e9] bg-[#fcfcfb] p-3" data-composition-chart-panel="{{ $pillarKey }}" aria-live="polite">
                <h4 class="text-xs font-semibold text-[#082754]">{{ $pillarLabel }} por profissional · menor para maior</h4>
                @if ($pillarRows)
                    <div class="mt-2" style="height:{{ max(150, count($pillarRows) * 34) }}px"><canvas role="img" aria-label="{{ $pillarLabel }} por profissional, ordem crescente" data-chart-type="bar" data-chart-scale="percent" data-chart="{{ Js::encode($pillarRows) }}"></canvas></div>
                @else
                    <p class="mt-2 text-xs text-[#63738a]">Não há dados comparáveis por profissional para este pilar no período.</p>
                @endif
            </div>
        @endforeach
        <p class="dubay-mix-note">A barra mostra a participação atual; o traço azul marca a meta cadastrada. <a href="#metas" data-dashboard-tab-link>Gerenciar metas</a>. “Outros serviços” permanece separado.</p>
    </article>
</section>

<section class="dubay-overview-grid" aria-label="Operação e oportunidades">
    <article class="dubay-overview-card dubay-operations-card">
        <h3>Desempenho operacional</h3>
        <div><span>Ativações realizadas</span><strong>{{ $activationCount === null ? 'Indisponível' : number_format($activationCount, 0, ',', '.') }}</strong></div>
        <div><span>Valor registrado em ativações</span><strong>{{ $activationValue === null ? 'Indisponível' : $money($activationValue) }}</strong></div>
    </article>
    <article class="dubay-overview-card dubay-opportunities">
        <span>INTELIGÊNCIA COMERCIAL</span><h3>Oportunidades do período</h3>
        <p>As ativações e os serviços estão disponíveis por profissional nos detalhes do período.</p>
        <a href="#profissionais" data-dashboard-tab-link>Ver profissionais →</a>
    </article>
</section>
