@php
    $entries = $analytics['ranking'] ?? [];
    if ($summary) {
        $entries = array_slice(array_filter($entries, fn ($row) => $row['position'] !== null), 0, 3);
    }
@endphp

@component('admin.dashboard-panel', [
    'id' => $panelId,
    'title' => $summary ? 'Destaques da equipe' : 'Desempenho dos profissionais',
    'detail' => $month ? 'Faturamento bruto · '.$month : 'Faturamento bruto',
    'paired' => $paired ?? false,
])
    @if ($entries)
        <table aria-labelledby="{{ $panelId }}" class="w-full table-fixed text-left text-sm">
            <thead class="bg-[#1e3245] text-xs text-[#c4d2dd]">
                <tr>
                    <th scope="col" class="py-2 pr-2">Profissional / unidade</th>
                    <th scope="col" class="w-[32%] py-2 pr-1 text-right break-words sm:pr-2">Faturamento</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#30475b] border-t border-[#30475b]">
                @foreach ($entries as $row)
                    <tr class="hover:bg-[#1e3245]">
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
        <div>@include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Os dados dos profissionais estão indisponíveis.'])</div>
    @endif
    @if ($summary)
        @slot('shortcut', 'Ver todos os profissionais')
        @slot('destination', 'profissionais')
    @endif
@endcomponent
