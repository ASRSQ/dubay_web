@component('admin.dashboard-panel', [
    'id' => $panelId,
    'title' => $summary ? 'Crescimento por unidade' : 'Evolução do faturamento por unidade',
    'detail' => $trends ? 'Variação do faturamento bruto entre janeiro e dezembro.' : '',
    'paired' => $paired ?? false,
])
@if ($trends)
    <dl class="divide-y divide-[#30475b]">
        @foreach ($trends as $trend)
            <div @class([
                'items-center gap-2 py-3',
                'flex flex-wrap justify-between' => $summary,
                'grid sm:grid-cols-[minmax(8rem,1fr)_minmax(0,3fr)_minmax(9.5rem,1fr)] sm:gap-4' => ! $summary,
            ])>
                <dt class="min-w-0 break-words text-sm font-medium">{{ $trend['unit'] }}</dt>
                <dd @class([
                    'min-w-0 items-center gap-3',
                    'grid grid-cols-[minmax(0,1fr)_auto] sm:col-span-2 sm:grid-cols-[minmax(0,3fr)_minmax(9.5rem,1fr)] sm:gap-4' => ! $summary,
                ])>
                    @unless ($summary)
                        <div aria-hidden="true" title="{{ $trend['unit'] }} · {{ $trend['value'] }}"
                            class="relative h-6 min-w-0 rounded bg-[#162638]">
                            <span class="absolute inset-y-0 left-1/2 z-10 w-px bg-[#9eb8cd]"></span>
                            @if ($trend['direction'] !== 0)
                                <span @class([
                                    'absolute top-1/2 h-2 -translate-y-1/2 rounded-sm',
                                    'left-1/2 bg-emerald-400' => $trend['direction'] > 0,
                                    'right-1/2 bg-red-400' => $trend['direction'] < 0,
                                ]) style="width: {{ 50 * abs($trend['number']) / $trendScale }}%"></span>
                            @endif
                        </div>
                    @endunless
                    <span @class([
                        'flex items-center gap-1.5 text-sm font-semibold tabular-nums sm:justify-end',
                        'text-emerald-300' => $trend['direction'] > 0,
                        'text-red-300' => $trend['direction'] < 0,
                        'text-[#c4d2dd]' => $trend['direction'] === 0,
                    ])>
                        <span aria-hidden="true">{{ match ($trend['direction']) { 1 => '↗', -1 => '↘', default => '→' } }}</span>
                        {{ $trend['value'] }}
                        <span class="sr-only">{{ match ($trend['direction']) { 1 => 'Crescimento', -1 => 'Queda', default => 'Sem variação' } }}</span>
                    </span>
                </dd>
            </div>
        @endforeach
    </dl>
@else
    @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Comparação indisponível para esta competência.'])
@endif
@if ($trendNotice)
    <div>@include('admin.dashboard-state', $trendNotice)</div>
@endif
@if ($summary)
    @slot('shortcut', 'Ver evolução detalhada')
    @slot('destination', 'evolucao')
@endif
@endcomponent
