<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diagnóstico financeiro Dubay</title>
    <style>
        body { margin: 0; background: #101c29; color: #eef4fa; font: 1rem/1.5 system-ui, sans-serif }
        main { max-width: 76rem; margin: auto; padding: 1rem }
        a, th { color: #f0cd92 }
        section { margin: 1.75rem 0 }
        .table { overflow: auto; border: 1px solid #496178; border-radius: .5rem }
        table { border-collapse: collapse; width: 100%; background: #192a3c }
        th, td { padding: .6rem; text-align: left; vertical-align: top; border-bottom: 1px solid #496178 }
        small { display: block; color: #c3d5e7 }
    </style>
</head>
<body>
<main>
    <a href="{{ route('admin.dashboard') }}">{{ config('dubay.data_driver') === 'real' ? 'Painel administrativo' : 'Painel de desenvolvimento (dados simulados)' }}</a>
    <h1>Diagnóstico financeiro</h1>
    <p>Dados reais do AppBarber. Cada coluna representa um totalizador diário informado pela fonte. A cobertura varia por rubrica e unidade.</p>
    <p>Publicação <time>{{ $published }}</time> · Última coleta com valor <time>{{ $latest ?? 'Indisponível' }}</time></p>
    @if ($delayed)<p role="status">Fonte desatualizada · sem novo valor confirmado nas últimas quatro horas.</p>@endif
    @if ($operation)
        <section>
            <h2>Monitor de coleta</h2>
            <p>Estado observado em <time>{{ $operation['observado_em'] ?? '—' }}</time> (Fortaleza).</p>
            <ul>
                @foreach (['financeiro' => 'Financeiro', 'revisao' => 'Revisão noturna'] as $name => $label)
                    @php($timer = $operation['timers'][$name] ?? [])
                    <li>{{ $label }} · Último disparo {{ $timer['ultima'] ?? '—' }} · Próxima coleta programada {{ $timer['proxima'] ?? '—' }}
                        · Resultado do processo {{ $timer['resultado'] ?? '—' }} · Pico do cgroup {{ $timer['pico_mib'] ?? '—' }} MiB</li>
                @endforeach
                @foreach ($units as $id => $unit)
                    @php($state = $operation['unidades'][$id] ?? [])
                    <li>{{ $unit }} · {{ ($state['pausada'] ?? false) ? 'Pausada. Sessão requer verificação manual.' : 'Sem pausa registrada' }}
                        · Última rubrica confirmada {{ $state['ultima_rubrica_em'] ?? '—' }}</li>
                @endforeach
                <li>Memória disponível da VPS {{ $operation['recursos']['disponivel_mib'] ?? '—' }} MiB
                    · Swap usada {{ $operation['recursos']['swap_usada_mib'] ?? '—' }} MiB
                    · PSI full {{ $operation['recursos']['psi_full_avg10'] ?? '—' }}%</li>
            </ul>
            <details>
                <summary>Histórico das execuções</summary>
                <div class="table" tabindex="0" role="region" aria-label="Histórico das execuções">
                    <table>
                        <thead><tr><th>Coleta</th><th>Unidade e referência</th><th>Resultado</th><th>Duração</th><th>RAM disponível antes / após a consulta</th></tr></thead>
                        <tbody>
                        @foreach ($operation['execucoes'] ?? [] as $run)
                            <tr>
                                <td>{{ $run['coletado_em'] ?? '—' }}</td>
                                <td>{{ $units[$run['unidade']] ?? '—' }} · {{ $run['data_referencia'] ?? '—' }}</td>
                                <td>{{ $run['status'] ?? '—' }} · {{ count($run['rubricas_confirmadas'] ?? []) }} fontes confirmadas
                                    @if (! empty($run['motivos']))<small>{{ implode(', ', $run['motivos']) }}</small>@endif
                                </td>
                                <td>{{ $run['duracao_s'] ?? '—' }} s</td>
                                <td>{{ $run['antes']['disponivel_mib'] ?? '—' }} / {{ $run['depois']['disponivel_mib'] ?? '—' }} MiB</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
    @endif
    @foreach ($units as $id => $unit)
        @php($days = $groups->get($id, collect()))
        @php($coverage = $days->flatten(1)->filter(fn ($row) => is_int($row['valor_centavos'] ?? null))->countBy('indicador'))
        <section>
            <h2>{{ $unit }}</h2>
            <div class="table" tabindex="0" role="region" aria-label="Rubricas diárias de {{ $unit }}">
                <table>
                    <thead><tr><th scope="col">Data de referência</th>@foreach ($labels as $code => $label)
                        <th scope="col">{{ $label }}<small>{{ $coverage->get($code, 0) }}/{{ $days->count() }} dias com valor</small></th>
                    @endforeach</tr></thead>
                    <tbody>
                    @forelse ($days as $day => $items)
                        @php($byId = $items->keyBy('indicador'))
                        <tr>
                            <th scope="row">{{ $day }}</th>
                            @foreach ($labels as $code => $label)
                                @php($entry = $byId->get($code, []))
                                @php($value = $entry['valor_centavos'] ?? null)
                                <td>
                                    {{ is_int($value) ? \App\Http\Controllers\Admin\DashboardFinancialRubrics::currency($value) : '—' }}
                                    <small>{{ match ($entry['estado'] ?? null) {
                                        'real' => 'Real · rubrica disponível',
                                        'real_parcial' => 'Parcial · dia em andamento',
                                        'desatualizado' => 'Desatualizado · último valor confirmado',
                                        default => 'Indisponível',
                                    } }}</small>
                                    @if (is_int($value))<small><time>{{ $entry['coletado_em'] }}</time></small>@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="7">Sem cobertura publicada para esta unidade.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</main>
</body>
</html>
