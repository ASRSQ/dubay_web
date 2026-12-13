@php
    $entries = $analytics['ranking'] ?? [];
    if ($summary) {
        $entries = array_slice(array_filter($entries, fn ($row) => $row['position'] !== null), 0, 3);
    }
@endphp

@component('admin.dashboard-panel', [
    'id' => $panelId,
    'title' => $summary ? 'Primeiros profissionais' : 'Ranking dos profissionais',
    'detail' => $month ? 'Faturamento bruto · '.$month : 'Faturamento bruto',
    'paired' => $paired ?? false,
])
    @if ($entries)
        <table aria-labelledby="{{ $panelId }}" class="w-full table-fixed text-left text-sm">
            <caption class="sr-only">Valores iguais compartilham a posição.</caption>
            <thead class="bg-[#1e3245] text-xs text-[#c4d2dd]">
                <tr>
                    <th scope="col" class="w-14 px-1 py-2 whitespace-nowrap sm:w-[16%] sm:px-2">Posição</th>
                    <th scope="col" class="py-2 pr-2">Profissional / unidade</th>
                    <th scope="col" class="w-[32%] py-2 pr-1 text-right break-words sm:pr-2">Faturamento</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#30475b] border-t border-[#30475b]">
                @foreach ($entries as $row)
                    <tr class="hover:bg-[#1e3245]">
                        <td class="px-1 py-2 tabular-nums sm:px-2">{{ $row['position'] ?? '—' }}</td>
                        <th scope="row" class="py-2 pr-2 font-medium break-words">
                            {{ $row['name'] }}
                            <span class="block text-xs font-normal text-[#abc0ce]">{{ $row['unit'] }}</span>
                        </th>
                        <td class="py-2 pr-1 text-right break-words tabular-nums sm:pr-2">{{ $money($row['cents']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div>@include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Ranking indisponível.'])</div>
    @endif
    @if ($summary)
        @slot('shortcut', 'Ver ranking completo')
        @slot('destination', 'ranking-profissionais')
    @endif
@endcomponent
