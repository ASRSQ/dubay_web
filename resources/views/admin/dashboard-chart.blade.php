@php
    $summary = $summary ?? false;
    $mix = $analytics['composition'] ?? null;
@endphp

@component('admin.dashboard-panel', [
    'id' => $chart['id'],
    'title' => $chart['title'],
    'detail' => $chart['detail'],
    'paired' => $paired ?? false,
])

    @if ($chart['type'] === 'doughnut' ? ($mix['chartable'] ?? false) : array_filter(array_column($chart['rows'], 'cents'), fn ($cents) => $cents !== null))
        <div @class([
            'relative min-w-0 shrink-0',
            'h-[clamp(12rem,24vw,14rem)]' => $summary,
            'h-[clamp(14rem,24vw,18rem)]' => ! $summary,
        ])>
            <canvas id="grafico-{{ $chart['id'] }}" class="max-w-full" aria-hidden="true"
                data-chart-type="{{ $chart['type'] }}" data-chart="{{ Js::encode($chart['rows']) }}"></canvas>
        </div>
    @elseif ($chart['type'] !== 'doughnut')
        <div>@include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Faturamento indisponível para o recorte.'])</div>
    @endif

    @if ($chart['type'] === 'doughnut')
        @if ($notice = $mix['notice'] ?? ($mix === null ? 'Composição indisponível.' : null))
            <div>@include('admin.dashboard-state', ['tone' => $mix['tone'] ?? 'unavailable', 'message' => $notice])</div>
        @endif
        @if ($mix['estimated'] ?? false)
            <div>@include('admin.dashboard-state', ['tone' => 'estimated', 'message' => 'Participações estimadas.'])</div>
        @endif
    @endif

    @if ($chart['rows'])
        <details class="text-sm" @if ($chart['type'] === 'doughnut' && ! $summary) open @endif>
            <summary class="cursor-pointer rounded-sm font-medium text-[#edc88e] focus-visible:outline-[#edc88e]">Valores do gráfico</summary>
            <dl class="mt-2 divide-y divide-[#30475b]">
                @foreach ($chart['rows'] as $row)
                    <div class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-2">
                        <dt>{{ $row['label'] }}</dt>
                        <dd class="tabular-nums">
                            {{ $money($row['cents']) }}
                            @if (isset($row['percent']))
                                <span class="text-[#abc0ce]">· {{ $percentage($row['percent']) }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </details>
    @endif
    @if ($chart['type'] === 'doughnut' && ($mix['mixSource'] ?? null))
        <p class="text-xs text-[#abc0ce]">Fonte AppBarber das participações · {{ $mix['mixSource'] }}</p>
    @endif
    @if ($summary)
        @slot('shortcut', $chart['type'] === 'line' ? 'Ver evolução detalhada' : 'Ver análise financeira')
        @slot('destination', $chart['type'] === 'line' ? 'evolucao' : 'analise-financeira')
    @endif
@endcomponent
