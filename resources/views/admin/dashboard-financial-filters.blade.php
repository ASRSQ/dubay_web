@if ($months)
                <div class="w-full min-w-0 sm:w-auto sm:max-w-full">
                    <form action="{{ route('admin.dashboard') }}" method="get" data-dashboard-filters aria-busy="false"
                        class="grid items-end gap-3 sm:grid-cols-[minmax(8rem,1fr)_minmax(11rem,1fr)_auto]">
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
                        @isset($publishedPeriod)
                            @foreach (['from' => ['Data inicial', $from], 'to' => ['Data final', $to]] as $field => [$label, $value])
                                <div class="min-w-0">
                                    <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium text-[#c4d2dd]">{{ $label }}</label>
                                    <input type="date" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}"
                                        min="{{ $publishedPeriod['from'] }}" max="{{ $publishedPeriod['to'] }}"
                                        @if ($dateError) aria-invalid="true" aria-describedby="date-error" @endif
                                        class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm text-white">
                                </div>
                            @endforeach
                            <div class="min-w-0">
                                <label for="indicator_id" class="mb-1.5 block text-sm font-medium text-[#c4d2dd]">Indicador financeiro</label>
                                <select id="indicator_id" name="indicator_id"
                                    @if ($rubricError) aria-invalid="true" aria-describedby="rubric-error" @endif
                                    class="min-h-11 w-full rounded-lg border border-[#53697b] bg-[#162638] px-3 text-sm text-white">
                                    <option value="">Todos os indicadores</option>
                                    @foreach ($rubricOptions as $id => $label)
                                        <option value="{{ $id }}" @selected($selectedRubric === $id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endisset
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="min-h-11 rounded-lg bg-[#edc88e] px-4 text-sm font-semibold text-[#0b1420] hover:bg-[#f6d9a9] focus-visible:outline-offset-4 focus-visible:outline-[#edc88e] disabled:cursor-wait disabled:opacity-65">Aplicar</button>
                            <a href="{{ route('admin.dashboard') }}" data-clear-filters class="inline-flex min-h-11 items-center rounded-lg border border-[#53697b] px-3 text-sm font-medium text-[#c4d2dd] hover:text-white focus-visible:outline-[#edc88e] aria-disabled:cursor-wait aria-disabled:opacity-65">Limpar filtros</a>
                        </div>
                    </form>
                    @isset($publishedPeriod)
                        <p class="mt-2 text-xs text-[#abc0ce]">Preencha as duas datas para consultar um intervalo em vez da competência.</p>
                    @endisset
                    <div class="w-full text-sm text-[#edc88e]" role="status" aria-atomic="true">
                        <span aria-hidden="true" data-filter-spinner hidden>
                            <svg class="mr-1 inline-block size-4 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 3a9 9 0 1 1-9 9" stroke-linecap="round"/>
                            </svg>
                        </span><span data-filter-status></span>
                    </div>
                </div>
            @else
                @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Competência indisponível'])
            @endif
            @if ($monthError)
                <p id="month-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $monthError }}</p>
            @endif
            @if ($unitError)
                <p id="unit-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $unitError }}</p>
            @endif
            @if ($dateError ?? null)
                <p id="date-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $dateError }}</p>
            @endif
            @if ($rubricError ?? null)
                <p id="rubric-error" role="alert" class="w-full text-sm text-[#ffb0aa]">{{ $rubricError }}</p>
            @endif
            @if ($filterNotice)
                <div class="w-full">@include('admin.dashboard-state', $filterNotice)</div>
            @endif
