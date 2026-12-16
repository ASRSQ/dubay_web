<section class="dubay-kpi-panel">
    <h2>Evolução mensal</h2>
    @if (! $professionalRankings['history'])
        <p class="text-sm text-[#abc0ce]">Dados indisponíveis para meses completos.</p>
    @else
        <div class="dubay-kpi-scroll" role="region" aria-label="Evolução mensal" tabindex="0">
            <table class="dubay-kpi-table">
                <thead><tr>
                    <th scope="col">Indicador</th>
                    @foreach ($professionalRankings['history'] as $column)
                        <th scope="col" @if ($column['selected']) data-month-selected @endif>{{ $column['label'] }}</th>
                    @endforeach
                    <th scope="col">Média histórica</th>
                </tr></thead>
                <tbody>
                    @foreach ([
                        'recorrencia' => ['Receita recorrente', 'centavos'],
                        'avulsos' => ['Receita de serviços avulsos', 'centavos'],
                        'extras' => ['Receita de serviços extras', 'centavos'],
                        'profissionais_produtos_valor' => ['Valor em produtos', 'centavos'],
                        'faturamento' => ['Faturamento total', 'centavos'],
                        'clientes_atendidos' => ['Clientes atendidos', 'quantidade'],
                        'profissionais_servicos_quantidade' => ['Serviços', 'quantidade'],
                        'servicos_por_cliente' => ['Serviços por cliente', 'quantidade'],
                        'ticket_medio' => ['Ticket médio', 'centavos'],
                        'metas' => ['Atingimento da meta', 'percentual'],
                    ] as $key => [$title, $scale])
                        @php
                            $present = array_column(array_column($professionalRankings['history'], 'amounts'), $key);
                        @endphp
                        <tr>
                            <th scope="row">{{ $title }}</th>
                            @foreach ($professionalRankings['history'] as $column)
                                <td @if ($column['selected']) data-month-selected @endif>
                                    {{ isset($column['amounts'][$key]) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((string) $column['amounts'][$key], $scale) : '—' }}
                                </td>
                            @endforeach
                            <td>{{ $present ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue(number_format(array_sum($present) / count($present), $scale === 'centavos' ? 0 : 2, '.', ''), $scale) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
