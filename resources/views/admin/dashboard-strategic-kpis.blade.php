@if (empty($professionalRankings['summary']))
    <p class="text-[#abc0ce]">{{ $professionalRankings['calendarError'] ?? 'Dados indisponíveis para o recorte selecionado.' }}</p>
@else
    @php
        $summary = $professionalRankings['summary'];
        $individual = $professionalRankings['professional'] !== '' ? reset($summary) : null;
        $measures = [
            'clientes_atendidos' => ['Clientes atendidos', 'quantidade'],
            'ticket_medio' => ['Ticket médio', 'centavos'],
            'servicos_por_cliente' => ['Serviços por cliente', 'quantidade'],
            'profissionais_servicos_quantidade' => ['Serviços', 'quantidade'],
            'profissionais_servicos_valor' => ['Valor em serviços', 'centavos'],
            'ativacoes_quantidade' => ['Ativações realizadas', 'quantidade'],
            'ativacoes_valor' => ['Valor em ativações', 'centavos'],
            'profissionais_produtos_quantidade' => ['Produtos', 'quantidade'],
            'profissionais_produtos_valor' => ['Valor em produtos', 'centavos'],
        ];
        $format = fn ($value, $scale) => $value === null ? '—' :
            \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue($value, $scale);
        $sum = function ($key) use ($summary) {
            $values = array_column(array_column($summary, 'values'), $key);
            if ($values === []) {
                return null;
            }

            return str_ends_with($key, '_valor')
                ? array_sum($values)
                : number_format(array_sum($values), str_ends_with($key, '_quantidade') ? 0 : 2, '.', '');
        };
        $valueFor = function (array $row, string $key) {
            if ($key !== 'servicos_por_cliente') {
                return $row['values'][$key] ?? null;
            }

            $services = $row['values']['profissionais_servicos_quantidade'] ?? null;
            $clients = $row['values']['clientes_atendidos'] ?? null;

            return \App\Http\Controllers\Admin\DashboardProfessionalRankings::servicesPerClient($services, $clients);
        };
        $cards = $measures + [
            'faturamento' => ['Faturamento', 'centavos'],
            'recorrencia' => ['Recorrência', 'centavos'],
            'extras' => ['Serviços extras', 'centavos'],
            'meta' => ['Atingimento da meta', 'percentual'],
        ];
    @endphp

    <div class="dubay-kpi-strip" aria-label="Resumo dos indicadores">
        @foreach ($cards as $key => [$name, $scale])
            <article class="dubay-kpi-tile">
                <h2>{{ $name }}</h2>
                @php
                    $value = $individual ? $valueFor($individual, $key) : $sum($key);
                @endphp
                @if ($value === null)
                    <p class="mt-1 text-xs text-[#abc0ce]">{{ ! $individual && in_array($key, ['clientes_atendidos', 'ticket_medio', 'servicos_por_cliente'], true) ? 'Disponível por colaborador' : 'Dados indisponíveis' }}</p>
                @else
                    <strong>{{ $format($value, $scale) }}</strong>
                @endif
            </article>
        @endforeach
    </div>

    <section class="dubay-kpi-panel">
        <h2>Composição do ticket médio</h2>
        @if (isset($individual['values']['ticket_medio']))
            <p class="text-xl font-semibold text-[#edc88e]">{{ $format($individual['values']['ticket_medio'], 'centavos') }}</p>
        @endif
        <p class="text-sm text-[#abc0ce]">Aguardando integração da composição por ativação, serviços avulsos, extras e produtos.</p>
    </section>

    <section class="dubay-kpi-panel">
        <h2>{{ $individual ? $individual['name'] : 'Comparativo por colaborador' }}</h2>
        @if (! $individual)
            <div class="dubay-kpi-toggle" role="group" aria-label="Forma de apresentação">
                <label><input type="radio" name="presentation-{{ $trackId }}" value="table" checked> Tabela</label>
                <label><input type="radio" name="presentation-{{ $trackId }}" value="chart"> Gráfico</label>
            </div>
            @php
                $maxServices = max([1, ...array_column(array_column($summary, 'values'), 'profissionais_servicos_valor')]);
            @endphp
            <ul class="dubay-kpi-bars" aria-label="Valor em serviços por colaborador">
                @foreach ($summary as $row)
                    @php($serviceValue = $row['values']['profissionais_servicos_valor'] ?? null)
                    @if (is_int($serviceValue) && $serviceValue >= 0)
                        <li>
                            <span>{{ $row['name'] }} · {{ $row['unit'] }} · {{ $format($serviceValue, 'centavos') }}</span>
                            <meter min="0" max="{{ $maxServices }}" value="{{ $serviceValue }}" aria-label="Valor em serviços de {{ $row['name'] }}"></meter>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
        <div class="dubay-kpi-scroll" role="region" aria-label="Comparativo de indicadores" tabindex="0">
            <table class="dubay-kpi-table">
                <thead>
                    <tr>
                        <th scope="col">Colaborador</th>
                        @foreach ($measures as [$name])
                            <th scope="col">{{ $name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary as $row)
                        <tr data-strategic-professional>
                            <th scope="row">
                                {{ $row['name'] }}
                                <small>{{ $row['unit'] }}</small>
                            </th>
                            @foreach ($measures as $key => [$name, $scale])
                                <td>{{ $format($valueFor($row, $key), $scale) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

@include('admin.dashboard-service-detail')
@include('admin.dashboard-monthly-history')
