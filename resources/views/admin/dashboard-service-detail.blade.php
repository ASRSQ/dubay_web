@php
    $activationRows = [];
    foreach ($professionalRankings['summary'] as $professionalRow) {
        foreach ($professionalRow['activations'] ?? [] as $item => $amounts) {
            $activationRows[] = [
                'name' => $professionalRow['name'],
                'unit' => $professionalRow['unit'],
                'item' => $item,
                'quantity' => $amounts['quantity'] ?? null,
                'value' => $amounts['value'] ?? null,
            ];
        }
    }
@endphp

@if ($activationRows)
    <section class="dubay-kpi-panel">
        <h2>Ativações por profissional</h2>
        <p class="mb-3 text-xs text-[#abc0ce]">Quantidade e valor de cada tipo de ativação associado ao profissional.</p>
        <div class="dubay-kpi-scroll" role="region" aria-label="Ativações por profissional" tabindex="0">
            <table class="dubay-kpi-table">
                <thead><tr>
                    <th scope="col">Profissional</th>
                    <th scope="col">Ativação</th>
                    <th scope="col">Quantidade</th>
                    <th scope="col">Valor</th>
                </tr></thead>
                <tbody>
                    @foreach ($activationRows as $row)
                        <tr data-professional-activation>
                            <th scope="row">{{ $row['name'] }}<small>{{ $row['unit'] }}</small></th>
                            <td>{{ $row['item'] }}</td>
                            <td>{{ $row['quantity'] === null ? '—' : \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue((string) $row['quantity'], 'quantidade') }}</td>
                            <td>{{ $row['value'] === null ? '—' : \App\Http\Controllers\Admin\DashboardProfessionalRankings::formatValue($row['value'], 'centavos') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

@if ($professionalRankings['services'])
    <section class="dubay-kpi-panel">
        <h2>Tipos de serviço por profissional</h2>
        <p class="mb-3 text-xs text-[#abc0ce]">Quantidade e valor informados para cada serviço. Um traço indica que a medida não está disponível.</p>
        <div class="dubay-kpi-scroll" role="region" aria-label="Serviços por profissional" tabindex="0">
            <table class="dubay-kpi-table">
                <thead><tr>
                    <th scope="col">Profissional</th>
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
