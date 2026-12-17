<form action="{{ route('admin.dashboard') }}#visao-geral" method="get" class="dubay-strategic-filters dubay-overview-date-filter" aria-label="Período da visão geral">
    @if (is_string($selectedUnit ?? null) && $selectedUnit !== '')
        <input type="hidden" name="unit_id" value="{{ $selectedUnit }}">
    @endif
    <label for="overview-date-from">De
        <input id="overview-date-from" name="date_from" type="date" value="{{ $professionalRankings['from'] }}">
    </label>
    <label for="overview-date-to">Até
        <input id="overview-date-to" name="date_to" type="date" value="{{ $professionalRankings['to'] }}">
    </label>
    <button type="submit">Aplicar período</button>
    <a class="dubay-calendar-reset" href="{{ route('admin.dashboard', array_filter(['unit_id' => $selectedUnit ?? null])) }}#visao-geral">Último período coletado</a>
</form>
