<form action="{{ route('admin.dashboard') }}#visao-geral" method="get" class="dubay-strategic-filters dubay-overview-date-filter" aria-label="Período da visão geral">
    @if (is_string($selectedUnit ?? null) && $selectedUnit !== '')
        <input type="hidden" name="unit_id" value="{{ $selectedUnit }}">
    @endif
    <label for="ranking-from">De
        <input id="ranking-from" name="ranking_from" type="date" value="{{ $professionalRankings['from'] }}">
    </label>
    <label for="ranking-to">Até
        <input id="ranking-to" name="ranking_to" type="date" value="{{ $professionalRankings['to'] }}">
    </label>
    <button type="submit">Aplicar período</button>
    <a class="dubay-calendar-reset" href="{{ route('admin.dashboard', array_filter(['unit_id' => $selectedUnit ?? null])) }}#visao-geral">Último período coletado</a>
</form>
