@component('admin.dashboard-panel', [
    'id' => 'titulo-ranking-profissionais',
    'title' => 'Ranking dos profissionais',
    'detail' => 'Dados reais do AppBarber',
])
    @if (empty($professionalRankings))
        @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Rankings profissionais indisponíveis.'])
    @else
        <form action="{{ route('admin.dashboard') }}#ranking-profissionais" method="get"
            class="grid gap-3 sm:grid-cols-2" aria-label="Filtros do ranking">
            @foreach (request()->only(['month', 'unit_id', 'from', 'to', 'indicator_id']) as $field => $value)
                @if (is_string($value))
                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="ranking_from" value="{{ $professionalRankings['from'] }}">
            <input type="hidden" name="ranking_to" value="{{ $professionalRankings['to'] }}">
            @foreach ([
                'ranking_unit' => ['Unidade do ranking', ['' => 'Todas as unidades'] + $professionalRankings['units'], $professionalRankings['unit']],
                'professional_id' => ['Profissional', ['' => 'Todos os profissionais'] + $professionalRankings['professionals'], $professionalRankings['professional']],
                'ranking_metric' => ['Indicador do ranking', $professionalRankings['metrics'], $professionalRankings['metric']],
            ] as $field => [$label, $options, $current])
                <div class="min-w-0">
                    <label class="mb-1 block text-sm font-medium text-[#c4d2dd]" for="{{ $field }}">{{ $label }}</label>
                    <select class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm text-white"
                        id="{{ $field }}" name="{{ $field }}">
                        @foreach ($options as $key => $option)
                            <option value="{{ $key }}" @selected($key === $current)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <button type="submit" class="min-h-11 justify-self-start rounded-lg bg-[#edc88e] px-4 text-sm font-semibold text-[#0b1420]">Aplicar filtros do ranking</button>
        </form>

        @if ($professionalRankings['entries'])
            <div class="min-w-0 overflow-x-auto" role="region" aria-label="Resultados do ranking" tabindex="0">
                <table class="w-full min-w-[22rem] text-left text-sm">
                    <thead class="bg-[#1e3245] text-[#c4d2dd]">
                        <tr>
                            <th scope="col" class="p-2">Profissional / unidade</th>
                            <th scope="col" class="p-2">Serviço, produto ou categoria</th>
                            <th scope="col" class="p-2 text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#30475b]">
                        @foreach ($professionalRankings['entries'] as $row)
                            <tr data-professional-ranking-row>
                                <th scope="row" class="p-2 font-medium">
                                    {{ $row['nome'] }}
                                    <span class="block text-xs font-normal text-[#abc0ce]">{{ $row['unit'] }}</span>
                                </th>
                                <td class="p-2">{{ $row['item'] ?? '—' }}</td>
                                <td class="p-2 text-right tabular-nums">{{ \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue($row['valor'], $row['scale']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Sem dados para os filtros selecionados.'])
        @endif
    @endif
@endcomponent
