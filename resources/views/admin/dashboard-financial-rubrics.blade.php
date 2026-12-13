<section id="rubricas-financeiras" aria-labelledby="titulo-rubricas-financeiras" class="mt-6 min-w-0 scroll-mt-5">
    @component('admin.dashboard-panel', [
        'id' => 'titulo-rubricas-financeiras',
        'title' => 'Rubricas financeiras',
        'detail' => 'Totalizadores diários do AppBarber por unidade.',
    ])
        @isset($financialNotice)
            @include('admin.dashboard-state', $financialNotice)
        @else
            @if ($financialRubrics['staleSince'])
                <p role="status" class="rounded-lg border border-[#78654b] bg-[#403629] px-3 py-2 text-sm text-[#f0d3aa]">
                    Fonte desatualizada · última coleta válida das unidades selecionadas em
                    <time datetime="{{ $financialRubrics['staleSince']['iso'] }}">{{ $financialRubrics['staleSince']['label'] }}</time>.
                </p>
            @endif
            <dl class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
                @foreach (['lastValid' => 'Última coleta válida', 'lastAttempt' => 'Última tentativa', 'published' => 'Publicação'] as $key => $label)
                    <div>
                        <dt class="text-[#abc0ce]">{{ $label }}</dt>
                        <dd class="font-medium tabular-nums">
                            @if ($financialRubrics[$key])
                                <time datetime="{{ $financialRubrics[$key]['iso'] }}">{{ $financialRubrics[$key]['label'] }}</time>
                            @else
                                Indisponível
                            @endif
                        </dd>
                    </div>
                @endforeach
                <div>
                    <dt class="text-[#abc0ce]">Fuso horário</dt>
                    <dd>{{ $financialRubrics['timezone'] }}</dd>
                </div>
            </dl>

            @unless ($financialRubrics['hasCoverage'])
                <div>@include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Cobertura por fonte indisponível nesta publicação.'])</div>
            @endunless

            @forelse ($financialRubrics['units'] as $unit)
                <div data-rubrics-unit="{{ $unit['id'] }}" class="min-w-0 space-y-2 border-t border-[#30475b] pt-4">
                    <h3 id="rubricas-unidade-{{ $loop->index }}" class="font-semibold text-[#edc88e]">{{ $unit['name'] }}</h3>
                    <div role="region" aria-labelledby="rubricas-unidade-{{ $loop->index }}" tabindex="0"
                        class="overflow-x-auto overscroll-x-contain rounded-lg border border-[#30475b] focus-visible:outline-[#edc88e]">
                        <table class="w-full min-w-[57rem] border-collapse text-left text-sm">
                            <caption class="sr-only">Valores e cobertura dos dias publicados na competência selecionada</caption>
                            <thead class="bg-[#1e3245] text-[#c4d2dd]">
                                <tr>
                                    <th scope="col" class="px-3 py-3 align-top">Data de referência</th>
                                    @foreach ($unit['headers'] as $header)
                                        <th scope="col" class="px-3 py-3 align-top">
                                            {{ $header['label'] }}
                                            <span class="mt-1 block text-xs font-normal text-[#abc0ce]">
                                                {{ $header['daysWithValues'] }} de {{ count($financialRubrics['days']) }} {{ count($financialRubrics['days']) === 1 ? 'dia' : 'dias' }} com valor
                                            </span>
                                            @if ($header['sourceDays'] !== null)
                                                <span class="block text-xs font-normal text-[#abc0ce]">{{ $header['sourceDays'] }} {{ $header['sourceDays'] === 1 ? 'dia' : 'dias' }} com registro de fonte</span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#30475b]">
                                @foreach ($financialRubrics['days'] as $date => $dayLabel)
                                    <tr data-rubrics-date="{{ $date }}">
                                        <th scope="row" class="px-3 py-3 align-top tabular-nums"><time datetime="{{ $date }}">{{ $dayLabel }}</time></th>
                                        @foreach ($unit['headers'] as $code => $header)
                                            @php
                                                $entry = $unit['records']->get($date)?->get($code);
                                                [$tone, $stateLabel] = match ($entry['source_state'] ?? null) {
                                                    'real' => ['available', 'Real · confirmado'],
                                                    'real_parcial' => ['partial', 'Real parcial'],
                                                    'desatualizado' => ['partial', 'Desatualizado'],
                                                    'indisponivel' => ['unavailable', 'Indisponível'],
                                                    default => ['empty', 'Sem registro'],
                                                };
                                            @endphp
                                            <td data-indicator="{{ $code }}" data-rubric-state="{{ $entry['source_state'] ?? 'sem_registro' }}" class="px-3 py-3 align-top">
                                                @if (is_int($entry['value'] ?? null))
                                                    <p class="mb-1.5 whitespace-nowrap font-semibold tabular-nums">{{ \App\Http\Controllers\Admin\DashboardFinancialRubrics::currency($entry['value']) }}</p>
                                                @endif
                                                @include('admin.dashboard-state', ['tone' => $tone, 'message' => $stateLabel])
                                                @if (isset($entry['collected']))
                                                    <p class="mt-1 text-xs tabular-nums text-[#abc0ce]">
                                                        Coleta válida <time datetime="{{ $entry['collected']['iso'] }}">{{ $entry['collected']['label'] }}</time>
                                                    </p>
                                                @endif
                                                @if (isset($entry['attempt']))
                                                    <p class="mt-1 text-xs tabular-nums text-[#abc0ce]">
                                                        Última tentativa <time datetime="{{ $entry['attempt']['iso'] }}">{{ $entry['attempt']['label'] }}</time>
                                                    </p>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div>@include('admin.dashboard-state', ['tone' => 'empty', 'message' => 'Sem rubricas publicadas para o recorte.'])</div>
            @endforelse
        @endisset
    @endcomponent
</section>
