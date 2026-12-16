@php
    $summary = $professionalRankings['summary'];
    $money = fn ($cents) => is_numeric($cents) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((int) $cents, 'centavos') : 'Indisponível';
    $sumMetric = function (string $metric) use ($summary) {
        $values = array_filter(array_column(array_column($summary, 'values'), $metric), fn ($value) => $value !== null);
        return $values === [] ? null : array_sum($values);
    };
    $clients = $sumMetric('clientes_atendidos');
    $ticket = $sumMetric('ticket_medio');
    $services = $sumMetric('profissionais_servicos_quantidade');
    $products = $sumMetric('profissionais_produtos_valor');
    $activationCount = $sumMetric('ativacoes_quantidade');
    $activationValue = $sumMetric('ativacoes_valor');
@endphp

<header class="dubay-overview-title">
    <div><p>UNIDADE SELECIONADA</p><h2>{{ $professionalRankings['unit'] === '' ? 'Visão consolidada' : $professionalRankings['units'][$professionalRankings['unit']] }}</h2></div>
    <div class="dubay-overview-period">{{ \Carbon\CarbonImmutable::parse($professionalRankings['from'])->format('d/m/Y') }}@if ($professionalRankings['from'] !== $professionalRankings['to']) a {{ \Carbon\CarbonImmutable::parse($professionalRankings['to'])->format('d/m/Y') }}@endif · atualizado {{ $professionalRankings['latest']?->format('d/m/Y H:i') ?? 'indisponível' }}</div>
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
        <div class="dubay-overview-unavailable"><span class="dubay-neutral-donut" aria-hidden="true"></span><span>Composição indisponível<br><small>Os valores dos rankings não estão conciliados com o faturamento.</small></span></div>
    </article>
    <article class="dubay-overview-card">
        <h3>Composição estratégica</h3><p>Participação atual versus ideal</p>
        <div class="dubay-overview-unavailable dubay-composition-empty">Participações por categoria indisponíveis para este recorte.</div>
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
