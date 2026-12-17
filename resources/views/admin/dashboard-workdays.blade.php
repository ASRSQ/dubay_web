@php
    $weekdayLabels = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
    $workdayQuery = array_filter([
        'unit_id' => $workdaySettings['unit'],
        'schedule_unit' => $workdaySettings['unit'],
        'schedule_period' => $workdaySettings['period'],
        'date_from' => $professionalRankings['from'] ?? null,
        'date_to' => $professionalRankings['to'] ?? null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

<section class="rounded-lg border border-[#dce2e8] bg-white p-4" aria-labelledby="titulo-dias-trabalho">
    <h2 id="titulo-dias-trabalho" class="text-lg font-semibold text-[#082754]">Dias de trabalho por profissional</h2>
    <p class="mt-1 text-sm text-[#63738a]">O padrão é segunda a sábado. Configure a jornada esperada de cada profissional para o mês; esses dias serão usados para distribuir o ritmo diário das metas.</p>

    @if (session('status'))
        <p role="status" class="mt-3 rounded border border-[#b8d5c7] bg-[#edf7f0] px-3 py-2 text-sm text-[#24543a]">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div role="alert" class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    <form action="{{ route('admin.dashboard') }}#configuracao" method="get" class="mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto]" aria-label="Selecionar unidade e mês dos dias de trabalho">
        <label class="text-sm font-medium text-[#082754]">Unidade
            <select name="schedule_unit" required class="mt-1 min-h-11 w-full rounded border border-[#cbd3de] bg-white px-3 text-[#082754]">
                <option value="" @selected($workdaySettings['unit'] === null)>Selecione a unidade</option>
                @foreach (['santa_quiteria' => 'Santa Quitéria', 'sobral' => 'Sobral'] as $unitId => $unitLabel)
                    <option value="{{ $unitId }}" @selected($workdaySettings['unit'] === $unitId)>{{ $unitLabel }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-[#082754]">Mês
            <input name="schedule_period" type="month" required value="{{ $workdaySettings['period'] }}" class="mt-1 min-h-11 w-full rounded border border-[#cbd3de] bg-white px-3 text-[#082754] [color-scheme:light]">
        </label>
        <button class="min-h-11 self-end rounded bg-[#c9a45c] px-4 font-semibold text-[#082754]" type="submit">Carregar profissionais</button>
    </form>

    @if ($workdaySettings['unit'] && $workdaySettings['professionals'])
        <form action="{{ route('admin.workdays.store', $workdayQuery) }}#configuracao" method="post" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="schedule_unit" value="{{ $workdaySettings['unit'] }}">
            <input type="hidden" name="schedule_period" value="{{ $workdaySettings['period'] }}">
            @foreach ($workdaySettings['professionals'] as $professionalKey => $professionalLabel)
                @php
                    $savedDays = $workdaySettings['weekdays'][$professionalKey] ?? $workdaySettings['defaultWeekdays'];
                    $savedDays = old('schedules.'.$professionalKey, $savedDays);
                @endphp
                <fieldset class="grid gap-3 rounded border border-[#e2e5e9] p-3 sm:grid-cols-[minmax(10rem,1fr)_2fr] sm:items-center">
                    <legend class="sr-only">Dias de trabalho de {{ $professionalLabel }}</legend>
                    <span class="font-medium text-[#082754]">{{ $professionalLabel }}</span>
                    <div class="flex flex-wrap gap-2">
                        <input type="hidden" name="schedules[{{ $professionalKey }}][]" value="0">
                        @foreach ($weekdayLabels as $day => $dayLabel)
                            <label class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded border border-[#dce2e8] px-2 text-xs text-[#082754]">
                                <input type="checkbox" name="schedules[{{ $professionalKey }}][]" value="{{ $day }}" @checked(in_array($day, array_map('intval', $savedDays), true))>
                                {{ $dayLabel }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-[#63738a]">As alterações valem para {{ $workdaySettings['period'] }} e não modificam agendamentos do AppBarber.</p>
                <button class="min-h-11 rounded bg-[#082754] px-5 font-semibold text-white" type="submit">Salvar dias de trabalho</button>
            </div>
        </form>
    @elseif ($workdaySettings['unit'])
        <p class="mt-4 text-sm text-[#63738a]">Não há profissionais publicados para esta unidade no catálogo de rankings atual.</p>
    @else
        <p class="mt-4 text-sm text-[#63738a]">Selecione uma unidade e um mês para configurar a jornada de cada profissional.</p>
    @endif
</section>
