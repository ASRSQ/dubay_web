<div class="mb-6 space-y-4" data-financial-summary>
    <div>
        <h2 class="text-xl font-semibold">Indicadores financeiros</h2>
        <p class="mt-1 text-sm text-[#abc0ce]">Soma dos dias com valor entre {{ end($financialRubrics['days']) }} e {{ reset($financialRubrics['days']) }}. Fonte AppBarber.</p>
        <p class="mt-1 text-sm text-[#abc0ce]">Os valores são totais por unidade. A fonte financeira ainda não identifica o profissional responsável.</p>
    </div>

    @if ($financialRubrics['staleSince'])
        <p role="status" class="rounded-lg border border-[#78654b] bg-[#403629] px-3 py-2 text-sm text-[#f0d3aa]">
            Fonte desatualizada · última coleta válida das unidades selecionadas em
            <time datetime="{{ $financialRubrics['staleSince']['iso'] }}">{{ $financialRubrics['staleSince']['label'] }}</time>.
        </p>
    @elseif ($financialRubrics['lastValid'])
        <p class="text-sm text-[#abc0ce]">Última coleta válida do recorte
            <time datetime="{{ $financialRubrics['lastValid']['iso'] }}">{{ $financialRubrics['lastValid']['label'] }}</time>.
        </p>
    @endif

    @foreach ($financialRubrics['units'] as $unit)
        <section class="space-y-2" data-financial-summary-unit="{{ $unit['id'] }}">
            <h3 class="font-semibold text-[#edc88e]">{{ $unit['name'] }}</h3>
            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($unit['headers'] as $code => $header)
                    <div data-financial-summary-indicator="{{ $code }}" class="rounded-xl border border-[#30475b] bg-[#162638] p-4">
                        <dt class="text-sm text-[#abc0ce]">{{ $header['label'] }}</dt>
                        <dd class="mt-1 text-xl font-semibold tabular-nums text-[#edc88e]">
                            {{ $header['totalCents'] === null ? 'Indisponível' : \App\Http\Controllers\Admin\DashboardFinancialRubrics::currency($header['totalCents']) }}
                        </dd>
                        <dd class="mt-1 text-xs text-[#abc0ce]">
                            {{ $header['daysWithValues'] }} de {{ count($financialRubrics['days']) }} dias publicados com valor
                        </dd>
                        @if ($header['confirmedDays'] < $header['daysWithValues'])
                            <dd class="mt-1 text-xs text-[#edc88e]">Inclui dias parciais ou com valor anterior confirmado</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </section>
    @endforeach
</div>
