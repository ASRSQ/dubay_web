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
    $activationByType = [];
    foreach ($activationRows as $row) {
        $activationByType[$row['item']] ??= ['quantity' => null, 'value' => null];
        foreach (['quantity', 'value'] as $measure) {
            if ($row[$measure] !== null) {
                $activationByType[$row['item']][$measure] = ($activationByType[$row['item']][$measure] ?? 0) + (int) $row[$measure];
            }
        }
    }
    $activationQuantityChart = collect($activationByType)->filter(fn ($amounts) => $amounts['quantity'] !== null)->map(fn ($amounts, $item) => ['label' => $item, 'cents' => $amounts['quantity']])->sortByDesc('cents')->values()->all();
    $activationValueChart = collect($activationByType)->filter(fn ($amounts) => $amounts['value'] !== null)->map(fn ($amounts, $item) => ['label' => $item, 'cents' => $amounts['value']])->sortByDesc('cents')->values()->all();

    $serviceByType = [];
    foreach ($professionalRankings['services'] as $row) {
        $serviceByType[$row['item']] ??= ['quantity' => null, 'value' => null];
        foreach (['quantity', 'value'] as $measure) {
            if (($row[$measure] ?? null) !== null) {
                $serviceByType[$row['item']][$measure] = ($serviceByType[$row['item']][$measure] ?? 0) + (int) $row[$measure];
            }
        }
    }
    $serviceQuantityChart = collect($serviceByType)->filter(fn ($amounts) => $amounts['quantity'] !== null)->map(fn ($amounts, $item) => ['label' => $item, 'cents' => $amounts['quantity']])->sortByDesc('cents')->take(10)->values()->all();
    $serviceValueChart = collect($serviceByType)->filter(fn ($amounts) => $amounts['value'] !== null)->map(fn ($amounts, $item) => ['label' => $item, 'cents' => $amounts['value']])->sortByDesc('cents')->take(10)->values()->all();
@endphp
@if ($activationRows)
    <section class="dubay-kpi-panel">
        <h2>Ativações por colaborador</h2>
        <p class="mb-3 text-xs text-[#abc0ce]">Inclui todos os serviços cujo nome no ranking do AppBarber identifica uma ativação, com quantidade e valor atribuídos ao profissional.</p>
        <div class="dubay-service-charts">
            @foreach ([['Ativações por tipo · quantidade', $activationQuantityChart, 'quantidade'], ['Ativações por tipo · valor registrado', $activationValueChart, 'centavos']] as [$title, $rows, $scale])
                @if ($rows)
                    <article class="dubay-service-chart">
                        <h3>{{ $title }}</h3>
                        <div class="dubay-service-chart-canvas" style="height: {{ max(170, count($rows) * 42) }}px">
                            <canvas aria-label="{{ $title }}" role="img" data-chart-type="bar" data-chart-scale="{{ $scale }}" data-chart="{{ Js::encode($rows) }}"></canvas>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
        <div class="dubay-kpi-scroll" role="region" aria-label="Ativações por colaborador" tabindex="0">
            <table class="dubay-kpi-table">
                <thead><tr>
                    <th scope="col">Colaborador</th>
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
        <h2>Tipos de serviço por colaborador</h2>
        <p class="mb-3 text-xs text-[#abc0ce]">Serviços retornados no ranking do período. O traço indica que a medida está indisponível.</p>
        <div class="dubay-service-charts">
            @foreach ([['10 principais · quantidade', $serviceQuantityChart, 'quantidade'], ['10 principais · valor registrado', $serviceValueChart, 'centavos']] as [$title, $rows, $scale])
                @if ($rows)
                    <article class="dubay-service-chart">
                        <h3>{{ $title }}</h3>
                        <div class="dubay-service-chart-canvas">
                            <canvas aria-label="{{ $title }}" role="img" data-chart-type="bar" data-chart-scale="{{ $scale }}" data-chart="{{ Js::encode($rows) }}"></canvas>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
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
