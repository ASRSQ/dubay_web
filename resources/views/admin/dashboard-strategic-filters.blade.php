<form action="{{ route('admin.dashboard') }}" method="get" class="dubay-strategic-filters" aria-label="Filtros da visão estratégica">
    @foreach ([
        'ranking_unit' => ['Unidade', ['' => 'Todas as unidades'] + $professionalRankings['units'], $professionalRankings['unit']],
        'professional_id' => ['Colaborador', ['' => 'Todos os colaboradores'] + $professionalRankings['professionals'], $professionalRankings['professional']],
    ] as $field => [$label, $items, $current])
        <label for="strategic-{{ $field }}">{{ $label }}
            <select id="strategic-{{ $field }}" name="{{ $field }}">
                @foreach ($items as $key => $item)
                    <option value="{{ $key }}" @selected($key === $current)>{{ $item }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
    <label for="ranking-from">Data inicial
        <input id="ranking-from" name="ranking_from" type="date" value="{{ $professionalRankings['from'] }}">
    </label>
    <label for="ranking-to">Data final
        <input id="ranking-to" name="ranking_to" type="date" value="{{ $professionalRankings['to'] }}">
    </label>
    <button type="submit">Aplicar</button>
    <a class="dubay-calendar-reset" href="{{ route('admin.dashboard') }}">Último período coletado</a>
    <p class="dubay-calendar-help">Para consultar um dia, deixe a data final em branco.</p>
</form>
