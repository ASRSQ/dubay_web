@if (! empty($professionalRankings))
    @include('admin.dashboard-strategic-kpis')
@else
@if (! empty($financialRubrics['units']))
    @include('admin.dashboard-financial-summary')
@endif

<div data-kpi-carousel>
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-x-5 gap-y-1">
        <h2 id="titulo-{{ $trackId }}" class="text-xl font-semibold">Indicadores {{ $selectedUnit === null ? 'do grupo' : 'da unidade' }}</h2>
        <div data-kpi-controls hidden>
            <div class="flex gap-2">
                <button type="button" data-kpi-previous aria-label="Indicador anterior" aria-controls="{{ $trackId }}"
                    class="size-11 rounded-lg border border-[#53697b] text-[#edc88e] hover:bg-[#1e3245] focus-visible:outline-[#edc88e] disabled:opacity-40">
                    <span aria-hidden="true">←</span>
                </button>
                <button type="button" data-kpi-next aria-label="Próximo indicador" aria-controls="{{ $trackId }}"
                    class="size-11 rounded-lg border border-[#53697b] text-[#edc88e] hover:bg-[#1e3245] focus-visible:outline-[#edc88e] disabled:opacity-40">
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </div>
    </div>
    @if ($indicatorNotice)
        <div class="mb-4">@include('admin.dashboard-state', $indicatorNotice)</div>
    @endif
    <div class="@container/kpis">
        <div id="{{ $trackId }}" data-kpi-track tabindex="0" role="region" aria-label="Cards de indicadores"
            class="grid snap-x snap-mandatory auto-cols-[100%] grid-flow-col items-stretch gap-4 overflow-x-auto overscroll-x-contain pb-2 focus-visible:-outline-offset-2 focus-visible:outline-[#edc88e] @min-[35rem]/kpis:auto-cols-[calc((100%-1rem)/2)] @min-[53rem]/kpis:auto-cols-[calc((100%-2rem)/3)] @min-[70rem]/kpis:auto-cols-[calc((100%-3rem)/4)] @min-[88rem]/kpis:auto-cols-[calc((100%-4rem)/5)]">
            @foreach ($cards as $card)
                <article @class([
                    'flex min-w-0 snap-start flex-col gap-3 rounded-xl border p-4 sm:p-5',
                    'border-[#796950] bg-[#213244]' => $loop->first,
                    'border-[#3a5264] bg-linear-to-br from-[#21384a] to-[#182c3d]' => ! $loop->first,
                ])>
                    <h3 class="flex items-center gap-2.5 font-semibold text-[#e3ebf2]">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0 {{ $loop->first ? 'text-[#edc88e]' : 'text-[#9eb8cd]' }}">
                            @switch($card['id'])
                                @case('I006')
                                @case('I007')
                                    <path d="M3 4v16h18M8 15v-3m5 3V8m5 7V5"/>
                                    @break
                                @case('I021')
                                    <circle cx="12" cy="7" r="3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/>
                                    @break
                                @case('I040')
                                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/>
                                    @break
                                @case('I017')
                                    <path d="M5 3l3 2 4-2 4 2 3-2v18l-3-2-4 2-4-2-3 2ZM9 10h6m-6 4h6"/>
                                    @break
                                @case('I018')
                                    <path d="m6 18 12-12"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/>
                                    @break
                            @endswitch
                        </svg>
                        {{ $card['title'] }}
                    </h3>
                    <div>
                        <p class="break-words font-serif text-3xl tabular-nums leading-tight {{ $loop->first ? 'text-[#edc88e]' : '' }}">{{ $card['value'] ?? '—' }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-medium">
                            @include('admin.dashboard-state', ['message' => $card['state'], 'tone' => match ($card['state']) {
                                'Disponível' => 'available',
                                'Cobertura parcial' => 'partial',
                                'Erro na consulta' => 'error',
                                default => 'unavailable',
                            }])
                            @if ($card['estimated'])
                                @include('admin.dashboard-state', ['tone' => 'estimated', 'message' => 'Estimativa'])
                            @endif
                        </div>
                        @if ($card['sourceAvailability'])
                            <p class="mt-2 text-xs {{ in_array($card['sourceAvailability'], ['NÃO VALIDADO', 'PARCIAL'], true) ? 'text-[#edc88e]' : 'text-[#c4d2dd]' }}">
                                Fonte AppBarber · {{ $card['sourceAvailability'] }}
                            </p>
                        @endif
                        @if ($card['reason'] !== null)
                            <p class="mt-1 text-sm break-words text-[#edc88e]">{{ $card['reason'] }}</p>
                        @endif
                    </div>
                    <p class="mt-auto text-sm leading-relaxed text-[#abc0ce]">{{ $card['description'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</div>

@endif
