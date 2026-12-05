@php
    $money = fn (?int $cents) => $cents === null ? 'Indisponível' : 'R$ '.number_format($cents / 100, 2, ',', '.');
    $percentage = fn ($value) => number_format($value, 2, ',', '.').'%';
    $charts = [
        ['id' => 'faturamento-mensal', 'title' => 'Evolução do faturamento bruto', 'detail' => $scopeLabel.' · histórico até '.$month, 'type' => 'line', 'rows' => $analytics['timeline']],
        ['id' => 'faturamento-unidades', 'title' => 'Comparativo geral entre unidades', 'detail' => 'Grupo · faturamento bruto na competência '.$month, 'type' => 'bar', 'rows' => $analytics['comparison']],
        ['id' => 'composicao-receitas', 'title' => 'Composição das receitas', 'detail' => $scopeLabel.' · quatro motores de receita', 'type' => 'doughnut', 'rows' => $analytics['composition']['items']],
    ];
@endphp

<section aria-label="Análise financeira" class="mt-8">
    @foreach ($analyticsNotices as $notice)
        <p class="mb-3 text-sm text-[#c4d2dd]">{{ $notice }}</p>
    @endforeach
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($charts as $chart)
            <section aria-labelledby="{{ $chart['id'] }}" @class([
                'min-w-0 rounded-xl border border-[#30475b] bg-[#162638] p-5 sm:p-6',
                'lg:col-span-2' => $chart['type'] === 'line',
            ])>
                <h2 id="{{ $chart['id'] }}" class="text-xl font-semibold">{{ $chart['title'] }}</h2>
                <p class="mt-1 text-sm text-[#abc0ce]">{{ $chart['detail'] }}</p>

                @if ($chart['type'] === 'doughnut' ? $analytics['composition']['chartable'] : array_filter(array_column($chart['rows'], 'cents'), fn ($cents) => $cents !== null))
                    <div class="relative mt-4 h-60 min-w-0 sm:h-72">
                        <canvas aria-hidden="true" data-chart-type="{{ $chart['type'] }}" data-chart="{{ Js::encode($chart['rows']) }}"></canvas>
                    </div>
                @elseif ($chart['type'] !== 'doughnut')
                    <p class="mt-4 text-sm text-[#c4d2dd]">Faturamento indisponível para o recorte.</p>
                @endif

                @if ($chart['type'] === 'doughnut')
                    @if ($analytics['composition']['notice'])
                        <p class="mt-4 text-sm text-[#edc88e]">{{ $analytics['composition']['notice'] }}</p>
                    @endif
                    @if ($analytics['composition']['estimated'])
                        <p class="mt-2 text-sm text-sky-200">Participações estimadas.</p>
                    @endif
                    @if ($analytics['composition']['mixSource'])
                        <p class="mt-2 text-xs text-[#abc0ce]">Fonte AppBarber das participações · {{ $analytics['composition']['mixSource'] }}</p>
                    @endif
                @endif

                @if ($chart['rows'])
                    <details class="mt-4 text-sm" @if ($chart['type'] === 'doughnut') open @endif>
                        <summary class="cursor-pointer font-medium text-[#edc88e]">Valores do gráfico</summary>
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
            </section>
        @endforeach
    </div>
</section>

<div class="mt-4 grid items-start gap-4 xl:grid-cols-2">
    <section aria-labelledby="ranking-profissionais" class="min-w-0 rounded-xl border border-[#30475b] bg-[#162638] p-5 sm:p-6">
        <h2 id="ranking-profissionais" class="text-xl font-semibold">Ranking dos profissionais</h2>
        <p class="mt-1 text-sm text-[#abc0ce]">Faturamento bruto na competência {{ $month }}. Valores iguais compartilham a posição.</p>
        @if ($analytics['ranking'])
            <table aria-labelledby="ranking-profissionais" class="mt-4 w-full table-fixed text-left text-sm">
                <thead class="text-xs text-[#c4d2dd]">
                    <tr>
                        <th scope="col" class="w-[16%] py-2 pr-2 break-words">Posição</th>
                        <th scope="col" class="py-2 pr-2">Profissional / unidade</th>
                        <th scope="col" class="w-[32%] py-2 text-right">Faturamento</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#30475b] border-t border-[#30475b]">
                    @foreach ($analytics['ranking'] as $row)
                        <tr>
                            <td class="py-2 pr-2 tabular-nums">{{ $row['position'] ?? '—' }}</td>
                            <th scope="row" class="py-2 pr-2 font-medium break-words">
                                {{ $row['name'] }}
                                <span class="block text-xs font-normal text-[#abc0ce]">{{ $row['unit'] }}</span>
                            </th>
                            <td class="py-2 text-right break-words tabular-nums">{{ $money($row['cents']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="mt-4 text-sm text-[#c4d2dd]">Ranking indisponível.</p>
        @endif
    </section>

    <section aria-labelledby="cumprimento-metas" class="min-w-0 rounded-xl border border-[#30475b] bg-[#162638] p-5 sm:p-6">
        <h2 id="cumprimento-metas" class="text-xl font-semibold">Cumprimento das metas</h2>
        <p class="mt-1 text-sm text-[#abc0ce]">Faturamento bruto na competência {{ $month }}</p>
        <div class="mt-4 divide-y divide-[#30475b]">
            @foreach ($analytics['targets'] as $target)
                <article class="py-4 first:pt-0 last:pb-0">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="font-semibold">{{ $target['label'] }}</h3>
                        @if ($target['percent'] !== null)
                            <p class="text-sm font-semibold tabular-nums {{ $target['percent'] >= 100 ? 'text-emerald-300' : 'text-[#edc88e]' }}">
                                {{ $percentage($target['percent']) }} · {{ $target['percent'] >= 100 ? 'Atingida' : 'Abaixo da meta' }}
                            </p>
                        @else
                            <p class="text-sm text-[#c4d2dd]">Cumprimento indisponível</p>
                        @endif
                    </div>
                    <dl class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        <div><dt class="text-[#abc0ce]">Meta</dt><dd class="tabular-nums">{{ $money($target['target']) }}</dd></div>
                        <div><dt class="text-[#abc0ce]">Realizado</dt><dd class="tabular-nums">{{ $money($target['actual']) }}</dd></div>
                    </dl>
                    @if ($target['fill'] !== null)
                        <div aria-hidden="true" class="mt-3 h-2 overflow-hidden rounded-full bg-[#30475b]">
                            <div class="h-full rounded-full {{ $target['percent'] >= 100 ? 'bg-emerald-400' : 'bg-[#edc88e]' }}"
                                style="width: {{ $target['fill'] }}%"></div>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
</div>
