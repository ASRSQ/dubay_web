@php
    $summary = $professionalRankings['summary'];
    $money = fn ($cents) => is_numeric($cents) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((int) $cents, 'centavos') : 'Indisponível';
    $sumMetric = function (string $metric) use ($summary) {
        $values = array_filter(array_column(array_column($summary, 'values'), $metric), fn ($value) => $value !== null);
        return $values === [] ? null : array_sum($values);
    };
    $clients = $sumMetric('clientes_atendidos');
    $ticket = $professionalRankings['professional'] === '' ? null : $sumMetric('ticket_medio');
    $services = $sumMetric('profissionais_servicos_quantidade');
    $products = $sumMetric('profissionais_produtos_valor');
    $activationCount = $sumMetric('ativacoes_quantidade');
    $activationValue = $sumMetric('ativacoes_valor');
    $composition = $professionalRankings['composition'];
    $mixColors = ['recorrencia' => '#082754', 'extras' => '#C3A369', 'produtos' => '#AFBCCB', 'avulsos' => '#53769F', 'outros' => '#D9DEE5'];
    $compositionItems = array_map(fn ($item) => $item + ['color' => $mixColors[$item['key']] ?? '#D9DEE5'], $composition['items']);
    $compositionChart = array_values(array_filter($compositionItems, fn ($item) => $item['cents'] > 0));
    $mixMax = max(1, ...array_column(array_values(array_filter($compositionItems, fn ($item) => $item['key'] !== 'outros')), 'percent'));
    $mixCenterTotal = $composition['total'] >= 100000 ? 'R$ '.number_format($composition['total'] / 100000, 1, ',', '.').' mil' : $money($composition['total']);
@endphp

<header class="dubay-overview-title">
    <div><p>UNIDADE SELECIONADA</p><h2>{{ $professionalRankings['unit'] === '' ? 'Visão consolidada' : $professionalRankings['units'][$professionalRankings['unit']] }}</h2></div>
    <div class="dubay-overview-period-block">
        <div class="dubay-overview-period">Atualizado {{ $professionalRankings['latest']?->format('d/m/Y H:i') ?? 'indisponível' }}</div>
        @include('admin.dashboard-strategic-filters')
    </div>
</header>

<section class="dubay-overview-kpis" aria-label="Desempenho da unidade">
    <article class="dubay-overview-revenue"><span>FATURAMENTO REALIZADO</span><strong>Indisponível</strong><small>Recebimentos e comandas ainda não conciliados.</small></article>
    <article><span>Clientes atendidos</span><strong>{{ $clients === null ? 'Indisponível' : number_format($clients, 0, ',', '.') }}</strong></article>
    <article><span>Ticket médio registrado</span><strong>{{ $ticket === null ? 'Indisponível' : $money($ticket) }}</strong><small>Valor apresentado conforme ranking atual.</small></article>
    <article><span>Serviços realizados</span><strong>{{ $services === null ? 'Indisponível' : number_format($services, 0, ',', '.') }}</strong></article>
</section>

<section class="dubay-overview-grid" aria-label="Composição e estratégia">
    <article class="dubay-overview-card">
        <h3>Motores de faturamento</h3><p>Distribuição da receita da unidade</p>
        @if ($compositionChart)
            <div class="dubay-mix-visual">
                <div class="dubay-mix-donut">
                    <canvas role="img" aria-label="Composição dos valores por categoria nos rankings" data-chart-type="doughnut" data-chart-legend="false" data-chart="{{ Js::encode($compositionChart) }}"></canvas>
                    <div><strong>{{ $mixCenterTotal }}</strong><small>Soma dos rankings</small></div>
                </div>
                <ul class="dubay-mix-legend">
                    @foreach ($compositionItems as $item)
                        @if ($item['cents'] > 0)
                            <li><i style="background:{{ $item['color'] }}"></i><span>{{ $item['label'] }}</span><strong>{{ $money($item['cents']) }}</strong><small>{{ number_format($item['percent'], 1, ',', '.') }}%</small></li>
                        @endif
                    @endforeach
                </ul>
            </div>
            <p class="dubay-mix-note">Composição dos valores registrados nos rankings. Não equivale ao faturamento conciliado com recebimentos e comandas.</p>
        @else
            <div class="dubay-overview-unavailable"><span class="dubay-neutral-donut" aria-hidden="true"></span><span>Sem valores nos rankings para este recorte.</span></div>
        @endif
    </article>
    <article class="dubay-overview-card">
        <h3>Composição estratégica</h3><p>Participação atual nos rankings</p>
        <div class="dubay-mix-bars">
            @foreach ($compositionItems as $item)
                @if ($item['key'] !== 'outros')
                    <div class="dubay-mix-bar-row"><span>{{ $item['label'] }}</span><div><i style="width:{{ $mixMax > 0 ? min(100, $item['percent'] / $mixMax * 100) : 0 }}%;background:{{ $item['color'] }}"></i></div><strong>{{ $item['percent'] === null ? '—' : number_format($item['percent'], 1, ',', '.').'%' }}</strong></div>
                @endif
            @endforeach
        </div>
        <p class="dubay-mix-note">Metas ideais ainda não estão cadastradas. “Outros serviços” aparece na rosca e não foi reclassificado como avulso.</p>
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
        <a href="#ranking-profissionais" data-dashboard-tab-link>Explorar indicadores →</a>
    </article>
</section>
