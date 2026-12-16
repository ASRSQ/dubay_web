@if ($professionalRankings['services'])
    <section class="dubay-kpi-panel">
        <h2>Tipos de serviço por colaborador</h2>
        <p class="mb-3 text-xs text-[#abc0ce]">Serviços retornados no ranking do período. O traço indica que a medida está indisponível.</p>
        <div class="dubay-kpi-scroll" role="region" aria-label="Serviços por colaborador" tabindex="0">
            <table class="dubay-kpi-table">
                <thead><tr>
                    <th scope="col">Colaborador</th>
                    <th scope="col">Serviço</th>
                    <th scope="col">Quantidade</th>
                    <th scope="col">Valor</th>
                </tr></thead>
                <tbody>
                    @foreach ($professionalRankings['services'] as $row)
                        <tr data-professional-service>
                            <th scope="row">{{ $row['name'] }}<small>{{ $row['unit'] }}</small></th>
                            <td>{{ $row['item'] }}</td>
                            <td>{{ isset($row['quantity']) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((string) $row['quantity'], 'quantidade') : '—' }}</td>
                            <td>{{ isset($row['value']) ? \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue($row['value'], 'centavos') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
