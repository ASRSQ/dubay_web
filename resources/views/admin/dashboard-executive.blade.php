@php
    $summary = $professionalRankings['summary'];
    $money = fn ($cents) => is_numeric($cents) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((int) $cents, 'centavos') : 'Dados indisponíveis';
    $sumMetric = function (string $metric) use ($summary) {
        $values = array_filter(array_column(array_column($summary, 'values'), $metric), fn ($value) => $value !== null);
        return $values === [] ? null : array_sum($values);
    };
@endphp
<div class="dubay-executive-hero">
    <div>
        <p class="executive-label">Resultado comercial · {{ $professionalRankings['unit'] === '' ? 'Visão consolidada' : $professionalRankings['units'][$professionalRankings['unit']] }}</p>
        <h2 class="mt-2 text-xl font-semibold">Faturamento realizado</h2>
        <strong class="mt-2">Dados indisponíveis</strong>
        <p class="mt-3 text-sm">Aguardando conciliação de recebimentos e comandas para confirmar o faturamento do período.</p>
    </div>
    <div class="border-l border-white/20 pl-5">
        <p class="executive-label">Período consultado</p>
        <p class="mt-2 text-lg font-semibold">{{ \Carbon\CarbonImmutable::parse($professionalRankings['from'])->format('d/m/Y') }}
            @if ($professionalRankings['from'] !== $professionalRankings['to'])
                a {{ \Carbon\CarbonImmutable::parse($professionalRankings['to'])->format('d/m/Y') }}
            @endif
        </p>
        <p class="mt-2 text-sm text-white/75">Meta e projeção aguardam metas configuradas e faturamento validado.</p>
        @if ($professionalRankings['latest'])
            <p class="mt-3 text-xs text-white/70">Atualizado {{ $professionalRankings['latest']->format('d/m/Y H:i') }}</p>
        @endif
    </div>
</div>

<dl class="dubay-executive-pulse" aria-label="Indicadores principais">
    @foreach ([
        'clientes_atendidos' => ['Clientes atendidos', 'quantidade'],
        'ticket_medio' => ['Ticket médio individual', 'centavos'],
        'profissionais_servicos_quantidade' => ['Serviços por profissional', 'quantidade'],
        'profissionais_produtos_valor' => ['Venda de produtos por profissional', 'centavos'],
    ] as $key => [$title, $scale])
        @php($metric = $sumMetric($key))
        <div>
            <dt>{{ $title }}</dt>
            <dd>{{ $metric === null ? 'Indisponível' : \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue($metric, $scale) }}</dd>
        </div>
    @endforeach
</dl>

<div class="dubay-executive-section">
    <div class="dubay-executive-heading">
        <div><h2>De onde vêm os resultados</h2><p>Indicadores individuais somados apenas para profissionais identificados.</p></div>
        <a class="text-sm underline" href="#ranking-profissionais" data-dashboard-tab-link>Ver equipe</a>
    </div>
    <div class="grid gap-3 md:grid-cols-3">
        @foreach ([
            ['Profissionais', 'profissionais_servicos_valor', 'Valor em serviços atribuídos', 'R$'],
            ['Serviços', 'servicos_valor', 'Valor por tipo de serviço', 'R$'],
            ['Produtos', 'profissionais_produtos_valor', 'Valor em produtos atribuídos', 'R$'],
        ] as [$label, $metric, $hint, $prefix])
            @php($value = $sumMetric($metric))
            <article class="dubay-kpi-tile">
                <h3>{{ $label }}</h3>
                <strong>{{ $value === null ? 'Indisponível' : $money($value) }}</strong>
                <p class="mt-1 text-xs text-[#63738a]">{{ $hint }}</p>
            </article>
        @endforeach
    </div>
</div>

<div class="dubay-executive-section">
    <div class="dubay-executive-heading">
        <div><h2>Leitura estratégica</h2><p>Disponibilidade e cobertura dos dados no recorte atual.</p></div>
    </div>
    <div class="grid gap-3 md:grid-cols-2">
        <p class="dubay-executive-unavailable">Faturamento e atingimento de meta aguardam conciliação financeira e metas cadastradas.</p>
        <p class="dubay-executive-unavailable">Recorrência, serviços extras, ocupação e retorno dependem de novas fontes validadas.</p>
    </div>
</div>
