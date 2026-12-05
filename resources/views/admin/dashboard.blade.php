<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel administrativo · Dubay</title>
    @vite('resources/css/app.css')
    @if (isset($analytics))
        @vite('resources/js/admin/dashboard.js')
    @endif
</head>
<body class="min-h-screen bg-[#0b1420] font-sans text-[#f4f7fb] antialiased">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:bg-white focus:p-3 focus:text-black">
        Ir para o conteúdo
    </a>

    <header class="border-b border-[#30475b] bg-[#101d2b]">
        <div class="mx-auto flex max-w-[100rem] flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-4 sm:px-8 lg:px-10 xl:px-14">
            <span class="font-serif text-2xl tracking-[0.18em] text-[#edc88e]">DUBAY</span>
            <nav aria-label="Seções do painel" class="flex gap-5 text-sm text-[#c4d2dd] sm:gap-8">
                <a class="py-1 hover:text-white focus-visible:outline-[#edc88e]" href="#indicadores">Indicadores</a>
                <a class="py-1 hover:text-white focus-visible:outline-[#edc88e]" href="#evolucao">Evolução</a>
            </nav>
        </div>
    </header>

    <main id="conteudo" class="mx-auto max-w-[100rem] px-5 pt-8 pb-12 sm:px-8 sm:pt-12 lg:px-10 xl:px-14">
        <header class="flex flex-wrap items-end justify-between gap-4 border-b border-[#30475b] pb-6">
            <div>
                <p class="mb-2 text-xs font-semibold tracking-[0.16em] text-[#edc88e] uppercase" id="dashboard-scope">{{ $scopeLabel }}</p>
                <h1 class="font-serif text-4xl leading-tight sm:text-5xl">Painel administrativo</h1>
            </div>
            @if ($months)
                <form action="{{ route('admin.dashboard') }}" method="get" class="grid w-full items-end gap-3 sm:w-auto sm:grid-cols-[minmax(8rem,1fr)_minmax(11rem,1fr)_auto]">
                    <div class="min-w-0">
                        <label for="month" class="mb-1.5 block text-sm font-medium text-[#c4d2dd]">Competência</label>
                        <select id="month" name="month" required
                            @if ($monthError) aria-invalid="true" aria-describedby="month-error" @endif
                            class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm tabular-nums text-white focus-visible:outline-[#edc88e]">
                            <option value="" disabled @selected($selectedMonth === null)>Selecione mês e ano</option>
                            @foreach ($months as $key => $label)
                                <option value="{{ $key }}" @selected($key === $selectedMonth)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="unit_id" class="mb-1.5 block text-sm font-medium text-[#c4d2dd]">Unidade</label>
                        <select id="unit_id" name="unit_id"
                            @if ($unitError) aria-invalid="true" aria-describedby="unit-error" @endif
                            class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm text-white focus-visible:outline-[#edc88e]">
                            <option value="" @selected($selectedUnit === null)>Todas as unidades</option>
                            @foreach ($unitOptions as $id => $label)
                                <option value="{{ $id }}" @selected($id === $selectedUnit)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="min-h-11 rounded-lg bg-[#edc88e] px-4 text-sm font-semibold text-[#0b1420] hover:bg-[#f6d9a9] focus-visible:outline-offset-4 focus-visible:outline-[#edc88e]">Aplicar</button>
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#53697b] px-3 text-sm font-medium text-[#c4d2dd] hover:text-white focus-visible:outline-[#edc88e]">Limpar filtros</a>
                    </div>
                </form>
            @else
                <p class="text-sm text-[#abc0ce]">Competência indisponível</p>
            @endif
            @if ($monthError)
                <p id="month-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $monthError }}</p>
            @endif
            @if ($unitError)
                <p id="unit-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $unitError }}</p>
            @endif
            @if ($filterNotice)
                <p role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $filterNotice }}</p>
            @endif
        </header>

        <section id="indicadores" aria-labelledby="titulo-indicadores" class="mt-8 scroll-mt-5">
            <div class="mb-4 flex flex-wrap items-baseline justify-between gap-x-5 gap-y-1">
                <h2 id="titulo-indicadores" class="text-xl font-semibold">Indicadores {{ $selectedUnit === null ? 'do grupo' : 'da unidade' }}</h2>
                @if ($indicatorNotice)
                    <p class="text-sm text-[#abc0ce]">{{ $indicatorNotice }}</p>
                @endif
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.15fr_1fr_1fr]">
                @foreach ($cards as $card)
                    <article @class([
                        'relative flex min-w-0 flex-col overflow-hidden rounded-xl border p-5 sm:p-6',
                        'justify-center border-[#796950] bg-[#213244] sm:col-span-2 lg:col-span-1 lg:row-span-2' => $loop->first,
                        'border-[#30475b] bg-[#162638]' => ! $loop->first,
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
                        <div class="mt-3 mb-2">
                            <p @class([
                                'break-words font-serif tabular-nums leading-tight',
                                'text-4xl text-[#edc88e] sm:text-5xl' => $loop->first,
                                'text-3xl' => ! $loop->first,
                            ])>{{ $card['value'] ?? '—' }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-medium">
                                <span @class([
                                    'rounded-md px-2 py-1',
                                    'bg-emerald-950 text-emerald-200' => $card['state'] === 'Disponível',
                                    'bg-amber-950 text-amber-200' => $card['state'] === 'Cobertura parcial',
                                    'bg-slate-800 text-slate-200' => $card['state'] === 'Indisponível',
                                    'bg-red-950 text-red-200' => $card['state'] === 'Erro na consulta',
                                ])>{{ $card['state'] }}</span>
                                @if ($card['estimated'])
                                    <span class="rounded-md bg-sky-950 px-2 py-1 text-sky-200">Estimativa</span>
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
                        <p class="text-sm leading-relaxed text-[#abc0ce]">{{ $card['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        @isset($analytics)
            @include('admin.dashboard-analytics')
        @endisset

        <section id="evolucao" aria-labelledby="titulo-evolucao" class="mt-8 scroll-mt-5 border-t border-[#30475b] pt-6">
            <h2 id="titulo-evolucao" class="text-xl font-semibold">Evolução do faturamento por unidade</h2>
            @if ($trends)
                <p class="mt-1 text-sm text-[#abc0ce]">Variação do faturamento bruto entre janeiro e dezembro.</p>
            @endif
            <div class="mt-4 rounded-xl border border-[#30475b] bg-[#101d2b] px-5 py-4 sm:px-6">
                @if ($trends)
                    <dl class="divide-y divide-[#30475b]">
                        @foreach ($trends as $trend)
                            <div class="grid items-center gap-2 py-3 sm:grid-cols-[minmax(8rem,1fr)_minmax(0,3fr)_minmax(9.5rem,1fr)] sm:gap-4">
                                <dt class="min-w-0 break-words text-sm font-medium">{{ $trend['unit'] }}</dt>
                                <dd class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-3 sm:col-span-2 sm:grid-cols-[minmax(0,3fr)_minmax(9.5rem,1fr)] sm:gap-4">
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
                    <p class="font-medium text-[#c4d2dd]">Comparação indisponível para esta competência.</p>
                @endif
                @if ($trendNotice)
                    <p class="mt-1 text-sm text-[#abc0ce]">{{ $trendNotice }}</p>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
