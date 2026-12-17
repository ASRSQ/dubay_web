@php
    $goalSummary = $professionalRankings['summary'] ?? [];
    $sumGoalMetric = function (string $metric) use ($goalSummary) {
        $values = array_filter(array_column(array_column($goalSummary, 'values'), $metric), fn ($value) => $value !== null);
        return $values === [] ? null : array_sum($values);
    };
    $goalClients = $sumGoalMetric('clientes_atendidos');
    $goalServices = $sumGoalMetric('profissionais_servicos_quantidade');
    $goalActivations = $sumGoalMetric('ativacoes_quantidade');
    $goalComposition = [];
    foreach (($professionalRankings['composition']['items'] ?? []) as $item) {
        $goalComposition[$item['key']] = $item['percent'];
    }
    $actualValues = [
        'faturamento' => null,
        'clientes_atendidos' => $goalClients,
        'ticket_medio' => $professionalRankings['ticketAverage'] ?? null,
        'servicos_quantidade' => $goalServices,
        'servicos_por_cliente' => \App\Http\Controllers\Admin\DashboardProfessionalRankings::servicesPerClient($goalServices, $goalClients),
        'ativacoes_quantidade' => $goalActivations,
        'recorrencia_participacao' => $goalComposition['recorrencia'] ?? null,
        'extras_participacao' => $goalComposition['extras'] ?? null,
        'produtos_participacao' => $goalComposition['produtos'] ?? null,
        'avulsos_participacao' => $goalComposition['avulsos'] ?? null,
    ];
    $selectedUnit = $selectedUnit ?? null;
    $actualScope = $selectedUnit ?: 'todas';
    $sameMonth = isset($professionalRankings['from'], $professionalRankings['to'])
        && substr($professionalRankings['from'], 0, 7) === $goalEditor['period']
        && substr($professionalRankings['to'], 0, 7) === $goalEditor['period'];
    $currentProfessional = $professionalRankings['professional'] ?? 'todos';
    $canCompareGoals = $sameMonth && $goalEditor['unit'] === $actualScope
        && $goalEditor['professional'] === ($currentProfessional !== '' ? $currentProfessional : 'todos');
    $formatGoal = function ($value, string $unit) {
        if ($value === null) return '—';
        return match ($unit) {
            'R$' => 'R$ '.number_format((float) $value, 2, ',', '.'),
            '%' => number_format((float) $value, 1, ',', '.').'%',
            'serviços' => number_format((float) $value, 2, ',', '.'),
            default => number_format((float) $value, 0, ',', '.'),
        };
    };
    $goalQuery = array_filter([
        'unit_id' => $selectedUnit,
        'month' => $selectedMonth ?? null,
        'from' => $from ?? null,
        'to' => $to ?? null,
        'indicator_id' => $selectedRubric ?? null,
    'professional_id' => ($professionalRankings['professional'] ?? '') !== '' ? $professionalRankings['professional'] : null,
        'date_from' => $professionalRankings['from'] ?? null,
        'date_to' => $professionalRankings['to'] ?? null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

<section id="metas" aria-label="Metas" class="mt-6 min-w-0 scroll-mt-5">
    @component('admin.dashboard-panel', [
        'id' => 'titulo-metas',
        'title' => 'Metas da Dubay',
        'detail' => 'Defina metas por empresa, unidade ou profissional. Clientes e indicadores de serviço são calculados quando houver dados; os quatro pilares usam percentuais de composição.',
    ])
        @if (session('status'))
            <p role="status" class="rounded-lg border border-[#b8d5c7] bg-[#edf7f0] px-3 py-2 text-sm text-[#24543a]">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('admin.goals.store', $goalQuery) }}#metas" method="post" class="grid gap-4 rounded-lg border border-[#dce2e8] bg-white p-4" aria-label="Assistente de metas" data-goal-wizard>
            @csrf
            <div class="grid gap-3 sm:grid-cols-3">
                <label class="text-sm font-medium text-[#082754]" for="wizard-period">1. Período
                    <input id="wizard-period" name="goal_period" type="month" required value="{{ $goalEditor['period'] }}" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754] [color-scheme:light]">
                </label>
                <label class="text-sm font-medium text-[#082754]" for="wizard-unit">2. Escopo
                <select id="wizard-unit" name="goal_unit" required class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]" data-professional-endpoint="{{ route('admin.goals.professionals') }}">
                    @foreach ($goalEditor['units'] as $key => $label)
                        <option value="{{ $key }}" @selected($key === $goalEditor['unit'])>{{ $label }}</option>
                    @endforeach
                </select>
                </label>
                <label class="text-sm font-medium text-[#082754]" for="wizard-professional">3. Profissional <small>(opcional)</small>
                    <select id="wizard-professional" name="professional_key" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]" data-selected-professional="{{ $goalEditor['professional'] }}">
                        <option value="todos" @selected($goalEditor['professional'] === 'todos')>Empresa/unidade inteira</option>
                        @foreach ($goalEditor['professionals'] as $key => $label)
                            <option value="{{ $key }}" data-unit="{{ explode(':', $key, 2)[0] }}" @selected($key === $goalEditor['professional'])>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <section class="grid gap-3 rounded-md bg-[#f4f3ef] p-4 sm:grid-cols-2" aria-labelledby="goal-operational-title">
                <div class="sm:col-span-2"><h3 id="goal-operational-title" class="font-semibold text-[#082754]">4. Metas de atendimento</h3><p class="text-sm text-[#63738a]">Defina a quantidade esperada de clientes e o ticket médio. A receita abaixo é apenas uma estimativa (clientes × ticket médio), não faturamento conciliado.</p></div>
                <label class="text-sm font-medium text-[#082754]" for="goal-clients">Clientes atendidos
                    <input id="goal-clients" name="goals[clientes_atendidos]" type="number" min="0" step="1" value="{{ old('goals.clientes_atendidos', $goalEditor['existing']['clientes_atendidos'] ?? '') }}" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]" data-estimate-clients>
                </label>
                <label class="text-sm font-medium text-[#082754]" for="goal-ticket">Ticket médio (R$)
                    <input id="goal-ticket" name="goals[ticket_medio]" type="number" min="0" step="0.01" value="{{ old('goals.ticket_medio', $goalEditor['existing']['ticket_medio'] ?? '') }}" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]" data-estimate-ticket>
                </label>
                <p class="sm:col-span-2 text-sm font-semibold text-[#082754]">Receita estimada: <output data-estimated-revenue>Preencha clientes e ticket médio</output></p>
            </section>

            <section class="grid gap-3 rounded-md border border-[#dce2e8] p-4 sm:grid-cols-2" aria-labelledby="goal-pillars-title">
                <div class="sm:col-span-2"><h3 id="goal-pillars-title" class="font-semibold text-[#082754]">5. Percentuais dos quatro pilares</h3><p class="text-sm text-[#63738a]">Informe a participação desejada de cada pilar. A soma não pode ultrapassar 100%.</p></div>
                @foreach (['recorrencia_participacao' => 'Recorrência', 'extras_participacao' => 'Serviços extras', 'produtos_participacao' => 'Produtos', 'avulsos_participacao' => 'Serviços avulsos'] as $key => $label)
                    <label class="text-sm font-medium text-[#082754]" for="goal-{{ $key }}">{{ $label }} (%)
                        <input id="goal-{{ $key }}" name="goals[{{ $key }}]" type="number" min="0" max="100" step="0.1" value="{{ old('goals.'.$key, $goalEditor['existing'][$key] ?? '') }}" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]" data-pillar-percent>
                    </label>
                @endforeach
                <p class="sm:col-span-2 text-sm font-semibold text-[#082754]">Soma dos pilares: <output data-pillar-total>0,0%</output></p>
            </section>

            <section class="grid gap-3 rounded-md border border-[#dce2e8] p-4 sm:grid-cols-2" aria-labelledby="goal-financial-title">
                <div class="sm:col-span-2"><h3 id="goal-financial-title" class="font-semibold text-[#082754]">Metas financeiras</h3><p class="text-sm text-[#63738a]">Configure valores em reais para comparar com as séries financeiras disponíveis. As metas de participação percentual acima continuam separadas.</p></div>
                @foreach (['receita_meta' => 'Receita total', 'recorrencia_valor_meta' => 'Recorrência', 'extras_valor_meta' => 'Serviços extras', 'produtos_valor_meta' => 'Produtos', 'avulsos_valor_meta' => 'Serviços avulsos'] as $key => $label)
                    <label class="text-sm font-medium text-[#082754]" for="goal-{{ $key }}">{{ $label }} · meta financeira (R$)
                        <input id="goal-{{ $key }}" name="goals[{{ $key }}]" type="number" min="0" step="0.01" value="{{ old('goals.'.$key, $goalEditor['existing'][$key] ?? '') }}" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]">
                    </label>
                @endforeach
            </section>

            <details class="rounded-md border border-[#dce2e8] p-4"><summary class="cursor-pointer font-semibold text-[#082754]">Metas operacionais adicionais</summary><div class="mt-3 grid gap-3 sm:grid-cols-3">
                @foreach (['servicos_quantidade' => 'Serviços realizados', 'servicos_por_cliente' => 'Serviços por cliente', 'ativacoes_quantidade' => 'Ativações realizadas'] as $key => $label)
                    <label class="text-sm font-medium text-[#082754]">{{ $label }}<input name="goals[{{ $key }}]" type="number" min="0" step="{{ $key === 'servicos_por_cliente' ? '0.01' : '1' }}" value="{{ old('goals.'.$key, $goalEditor['existing'][$key] ?? '') }}" class="mt-1 min-h-11 w-full rounded-md border border-[#cbd3de] bg-white px-3 text-[#082754]"></label>
                @endforeach
            </div></details>
            <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-xs text-[#63738a]">6. Revise os valores acima. Ao salvar, as metas preenchidas deste escopo e período serão atualizadas juntas.</p><button type="submit" class="min-h-11 rounded-md bg-[#082754] px-5 font-semibold text-white">Salvar metas</button></div>
        </form>

        <div class="overflow-x-auto rounded-lg border border-[#dce2e8]">
            <table class="w-full min-w-[54rem] text-left text-sm">
                <thead class="bg-[#edf1f6] text-[#082754]"><tr>
                    <th scope="col" class="p-3">Indicador</th>
                    <th scope="col" class="p-3">Meta definida</th>
                    <th scope="col" class="p-3">Realizado no intervalo</th>
                    <th scope="col" class="p-3">Atingimento</th>
                    <th scope="col" class="p-3">Ações</th>
                </tr></thead>
                <tbody class="divide-y divide-[#dce2e8]">
                    @forelse ($goalEditor['goals'] as $goal)
                        @php
                            $metric = $goalEditor['metrics'][$goal->metric_key];
                            $actual = $canCompareGoals ? ($actualValues[$goal->metric_key] ?? null) : null;
                            if ($metric['unit'] === 'R$' && $actual !== null) $actual = $actual / 100;
                            $attainment = $actual !== null && (float) $goal->target_value > 0 ? $actual / (float) $goal->target_value * 100 : null;
                        @endphp
                        <tr>
                            <th scope="row" class="p-3 font-medium text-[#082754]">{{ $metric['label'] }}</th>
                            <td class="p-3 tabular-nums">{{ $formatGoal($goal->target_value, $metric['unit']) }}</td>
                            <td class="p-3 tabular-nums">
                                @if (! $canCompareGoals)
                                    — <small class="block text-[#63738a]">Selecione o mesmo mês e unidade no painel</small>
                                @elseif ($actual === null)
                                    — <small class="block text-[#63738a]">Dado ainda indisponível</small>
                                @else
                                    {{ $formatGoal($actual, $metric['unit']) }}
                                @endif
                            </td>
                            <td class="p-3 tabular-nums">
                                @if ($attainment !== null)
                                    {{ number_format($attainment, 1, ',', '.') }}%
                                    <div class="mt-1 h-1.5 w-28 overflow-hidden rounded-full bg-[#e8ebef]"><span class="block h-full bg-[#c9a45c]" style="width:{{ min(100, $attainment) }}%"></span></div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="p-3">
                                <div class="flex items-center gap-2">
                                    <form action="{{ route('admin.goals.store', $goalQuery) }}#metas" method="post" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="goal_unit" value="{{ $goal->unit_id }}">
                                        <input type="hidden" name="goal_period" value="{{ $goal->period }}">
                                        <input type="hidden" name="professional_key" value="{{ $goal->professional_key }}">
                                        <input type="hidden" name="metric_key" value="{{ $goal->metric_key }}">
                                        <input name="target_value" aria-label="Nova meta · {{ $metric['label'] }}" type="number" min="0" max="9999999999.99" step="{{ $metric['step'] }}" value="{{ $goal->target_value }}" required class="min-h-9 w-28 rounded border border-[#cbd3de] bg-white px-2 text-[#082754]">
                                        <button class="text-[#082754] underline" type="submit">Atualizar</button>
                                    </form>
                                    <form action="{{ route('admin.goals.destroy', ['goal' => $goal->id] + $goalQuery) }}#metas" method="post" onsubmit="return confirm('Remover esta meta?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-700 underline" type="submit">Remover</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="p-4 text-[#63738a]" colspan="5">Nenhuma meta cadastrada para este mês e escopo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-[#63738a]">A coluna “Realizado” mostra o percentual atual e “Meta definida” mostra o objetivo cadastrado. Clientes, ticket médio e serviços usam os dados publicados; metas de faturamento não são usadas nesta seção.</p>
    @endcomponent
</section>
