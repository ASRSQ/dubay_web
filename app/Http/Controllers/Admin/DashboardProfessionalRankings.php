<?php

namespace App\Http\Controllers\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final class DashboardProfessionalRankings
{
    private const UNITS = ['santa_quiteria' => 'Santa Quitéria', 'sobral' => 'Sobral'];

    private const METRICS = [
        'clientes_atendidos' => 'Clientes atendidos',
        'ticket_medio' => 'Ticket médio por profissional',
        'tempo_atendimento' => 'Tempo em atendimento',
        'profissionais_servicos_quantidade' => 'Serviços · quantidade por profissional',
        'profissionais_servicos_valor' => 'Serviços · valor por profissional',
        'servicos_quantidade' => 'Tipos de serviço · quantidade',
        'servicos_valor' => 'Tipos de serviço · valor',
        'categorias_servicos_quantidade' => 'Categorias de serviços · quantidade',
        'categorias_servicos_valor' => 'Categorias de serviços · valor',
        'profissionais_produtos_quantidade' => 'Produtos · quantidade por profissional',
        'profissionais_produtos_valor' => 'Produtos · valor por profissional',
        'produtos_quantidade' => 'Tipos de produto · quantidade',
        'produtos_valor' => 'Tipos de produto · valor',
    ];

    public static function prepare(Request $request, ?string $dashboardUnit): array
    {
        $path = config('dubay.rankings_export_path');
        if (! is_string($path) || ! is_readable($path)) {
            return [];
        }

        $snapshot = json_decode(file_get_contents($path) ?: '', true);
        if (($snapshot['versao'] ?? null) !== 1 || empty($snapshot['periodos'])) {
            return [];
        }

        $periods = $snapshot['periodos'];
        krsort($periods);
        $query = $request->query();
        $period = self::selection($query['ranking_period'] ?? null, $periods, array_key_first($periods));
        [$from, $to] = explode('_', $period);
        $customFrom = $query['date_from'] ?? $query['ranking_from'] ?? '';
        $customTo = $query['date_to'] ?? $query['ranking_to'] ?? '';
        $calendarError = null;
        if ($customFrom !== '' || $customTo !== '') {
            $to = $customTo === '' ? $customFrom : $customTo;
            if (! self::validDate($customFrom) || ! self::validDate($to) || $customFrom > $to) {
                $calendarError = 'Informe um dia ou um intervalo em ordem cronológica.';
                $from = is_string($customFrom) ? $customFrom : '';
                $to = is_string($to) ? $to : '';
            } else {
                $from = $customFrom;
            }
        }

        $key = $from.'_'.$to;
        $selectedReports = $calendarError === null ? ($periods[$key] ?? []) : [];
        $unit = self::selection($dashboardUnit ?? $query['unit_id'] ?? $query['ranking_unit'] ?? null, ['' => 'Todas as unidades'] + self::UNITS, '');
        $metric = self::selection($query['ranking_metric'] ?? null, self::METRICS, 'clientes_atendidos');

        $professionals = [];
        $entries = [];
        $sources = [];
        foreach (($selectedReports ?: $periods[$period]) as $unitId => $reports) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unitId !== $unit)) {
                continue;
            }

            foreach ($reports as $report) {
                foreach ($report['linhas'] as $row) {
                    if (self::isReceptionist($row['nome'] ?? '')) continue;
                    $professionals[$unitId.':'.$row['id']] = $row['nome'].' · '.self::UNITS[$unitId];
                }
            }
        }

        foreach ($selectedReports as $unitId => $reports) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unitId !== $unit)) {
                continue;
            }

            if (isset($reports[$metric])) {
                $report = $reports[$metric];
                $sources[self::UNITS[$unitId]] = [
                    'lastCollection' => CarbonImmutable::parse($report['coletado_em'])->format('d/m/Y H:i'),
                    'omitted' => $report['omitidas'],
                ];
                foreach ($report['linhas'] as $row) {
                    if (self::isReceptionist($row['nome'] ?? '')) continue;
                    $entries[] = $row + [
                        'key' => $unitId.':'.$row['id'],
                        'unit' => self::UNITS[$unitId],
                        'scale' => $report['escala'],
                    ];
                }
            }
        }

        asort($professionals, SORT_NATURAL | SORT_FLAG_CASE);
        $professional = self::selection($query['professional_id'] ?? null, $professionals, '');
        if ($professional !== '') {
            $entries = array_values(array_filter($entries, fn (array $row) => $row['key'] === $professional));
        }
        usort($entries, fn (array $a, array $b) => $b['valor'] <=> $a['valor']);

        $summary = [];
        foreach ($selectedReports as $unitId => $reports) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unitId !== $unit)) {
                continue;
            }

            foreach (['clientes_atendidos', 'ticket_medio', 'profissionais_servicos_quantidade', 'profissionais_servicos_valor',
                'profissionais_produtos_quantidade', 'profissionais_produtos_valor'] as $name) {
                foreach ($reports[$name]['linhas'] ?? [] as $row) {
                    if (self::isReceptionist($row['nome'] ?? '')) continue;
                    $key = $unitId.':'.$row['id'];
                    if ($professional !== '' && $key !== $professional) {
                        continue;
                    }
                    $summary[$key] ??= ['name' => $row['nome'], 'unit' => self::UNITS[$unitId], 'values' => []];
                    $summary[$key]['values'][$name] = $row['valor'];
                }
            }
        }
        foreach (self::activationSummary($selectedReports, $unit, $professional) as $key => $activation) {
            $summary[$key] ??= ['name' => $activation['name'], 'unit' => $activation['unit'], 'values' => []];
            $summary[$key]['values']['ativacoes_quantidade'] = $activation['quantity'];
            $summary[$key]['values']['ativacoes_valor'] = $activation['value'];
            $summary[$key]['activations'] = $activation['items'];
        }
        uasort($summary, fn (array $a, array $b) =>
            ($b['values']['profissionais_servicos_valor'] ?? -1) <=> ($a['values']['profissionais_servicos_valor'] ?? -1));

        $professionalComposition = [];
        foreach ($professionals as $key => $label) {
            $mix = self::composition($selectedReports, $unit, $key);
            foreach ($mix['items'] as $item) {
                if ($item['key'] === 'outros' || $item['percent'] === null) continue;
                $professionalComposition[$item['key']][] = [
                    'label' => preg_replace('/\s+·\s+.+$/u', '', $label),
                    'cents' => $item['percent'],
                    'color' => '#082754',
                ];
            }
        }
        foreach ($professionalComposition as &$rows) {
            usort($rows, fn (array $left, array $right) => $left['cents'] <=> $right['cents']);
        }
        unset($rows);

        return [
            'period' => $period, 'from' => $from, 'to' => $to,
            'calendarError' => $calendarError,
            'latest' => self::latest($selectedReports, $unit),
            'composition' => self::composition($selectedReports, $unit, $professional),
            'ticketAverage' => self::weightedTicketAverage($selectedReports, $unit, $professional),
            'history' => self::monthlyHistory($periods, $unit, $professional, $from),
            'services' => self::services($selectedReports, $unit, $professional),
            'units' => self::UNITS, 'unit' => $unit,
            'metrics' => self::METRICS, 'metric' => $metric,
            'professionals' => $professionals, 'professional' => $professional,
            'professionalComposition' => $professionalComposition,
            'entries' => $entries, 'sources' => $sources, 'summary' => $summary,
        ];
    }

    private static function validDate(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $parts)) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private static function latest(array $reports, string $unit): ?CarbonImmutable
    {
        $times = [];
        foreach ($reports as $unitId => $sources) {
            if ($unit === '' || $unit === $unitId) {
                foreach ($sources as $source) {
                    $times[] = CarbonImmutable::parse($source['coletado_em']);
                }
            }
        }

        return $times === [] ? null : max($times);
    }

    private static function services(array $reports, string $unit, string $professional): array
    {
        $rows = [];
        foreach ($reports as $unitId => $sources) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unit !== $unitId)) {
                continue;
            }

            foreach (['servicos_quantidade' => 'quantity', 'servicos_valor' => 'value'] as $source => $field) {
                foreach ($sources[$source]['linhas'] ?? [] as $row) {
                    $owner = $unitId.':'.$row['id'];
                    if ($professional !== '' && $owner !== $professional) {
                        continue;
                    }
                    $item = $row['item'];
                    if (! is_string($item) || $item === '') {
                        continue;
                    }
                    $rows[$owner][$item] ??= ['name' => $row['nome'], 'unit' => self::UNITS[$unitId], 'item' => $item];
                    $rows[$owner][$item][$field] = ($rows[$owner][$item][$field] ?? 0) + $row['valor'];
                }
            }
        }

        $items = array_merge([], ...array_map('array_values', array_values($rows)));
        usort($items, fn ($a, $b) => [$a['unit'], $a['name'], $a['item']] <=> [$b['unit'], $b['name'], $b['item']]);

        return $items;
    }

    /** Agrega todos os serviços cujo nome identifica uma ativação, por profissional. */
    private static function activationSummary(array $reports, string $unit, string $professional): array
    {
        $summary = [];
        foreach ($reports as $unitId => $sources) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unit !== $unitId)) {
                continue;
            }
            foreach ([
                'servicos_quantidade' => ['field' => 'quantity', 'scale' => 'quantidade'],
                'servicos_valor' => ['field' => 'value', 'scale' => 'centavos'],
            ] as $source => $measure) {
                foreach ($sources[$source]['linhas'] ?? [] as $row) {
                    $owner = $unitId.':'.$row['id'];
                    $item = is_string($row['item'] ?? null) ? trim($row['item']) : '';
                    if (($professional !== '' && $owner !== $professional) || ! self::isActivation($item)) {
                        continue;
                    }
                    $amount = (int) $row['valor'];
                    $summary[$owner] ??= [
                        'quantity' => 0, 'value' => 0, 'items' => [],
                        'name' => $row['nome'], 'unit' => self::UNITS[$unitId],
                    ];
                    $summary[$owner][$measure['field']] += $amount;
                    $summary[$owner]['items'][$item][$measure['field']] =
                        ($summary[$owner]['items'][$item][$measure['field']] ?? 0) + $amount;
                }
            }
        }

        return $summary;
    }

    private static function isActivation(string $item): bool
    {
        $normalized = strtr(mb_strtolower($item), ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);

        return str_contains($normalized, 'ativac');
    }

    /** Composição dos valores dos rankings. Não representa faturamento conciliado. */
    private static function composition(array $reports, string $unit, string $professional): array
    {
        $amounts = ['recorrencia' => 0, 'extras' => 0, 'produtos' => 0, 'avulsos' => 0, 'outros' => 0];
        $complete = true;
        $includedUnits = 0;
        foreach ($reports as $unitId => $sources) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unit !== $unitId)) {
                continue;
            }
            $includedUnits++;
            foreach (['categorias_servicos_valor', 'profissionais_servicos_valor', 'profissionais_produtos_valor', 'produtos_valor'] as $required) {
                if (! isset($sources[$required]) || ($sources[$required]['omitidas'] ?? 0) > 0) {
                    $complete = false;
                }
            }
            $categoryTotal = 0;
            $serviceTotal = 0;
            $productProfessionalTotal = 0;
            $productDetailTotal = 0;
            foreach ($sources['categorias_servicos_valor']['linhas'] ?? [] as $row) {
                if ($professional !== '' && $unitId.':'.$row['id'] !== $professional) {
                    continue;
                }
                $categoryTotal += (int) $row['valor'];
                $category = is_string($row['item'] ?? null) ? mb_strtolower(trim($row['item'])) : '';
                $category = strtr($category, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
                $key = match ($category) {
                    'recorrencia' => 'recorrencia',
                    'extra', 'extras' => 'extras',
                    'avulso', 'avulsos' => 'avulsos',
                    default => 'outros',
                };
                $amounts[$key] += (int) $row['valor'];
            }
            foreach ($sources['profissionais_servicos_valor']['linhas'] ?? [] as $row) {
                if ($professional === '' || $unitId.':'.$row['id'] === $professional) {
                    $serviceTotal += (int) $row['valor'];
                }
            }
            foreach ($sources['profissionais_produtos_valor']['linhas'] ?? [] as $row) {
                if ($professional === '' || $unitId.':'.$row['id'] === $professional) {
                    $amounts['produtos'] += (int) $row['valor'];
                    $productProfessionalTotal += (int) $row['valor'];
                }
            }
            foreach ($sources['produtos_valor']['linhas'] ?? [] as $row) {
                if ($professional === '' || $unitId.':'.$row['id'] === $professional) {
                    $productDetailTotal += (int) $row['valor'];
                }
            }
            if ($categoryTotal !== $serviceTotal || $productProfessionalTotal !== $productDetailTotal) {
                $complete = false;
            }
        }

        $labels = ['recorrencia' => 'Recorrência', 'extras' => 'Serviços extras', 'produtos' => 'Produtos', 'avulsos' => 'Serviços avulsos', 'outros' => 'Outros serviços'];
        $total = array_sum($amounts);
        $items = [];
        foreach ($labels as $key => $label) {
            $items[] = ['key' => $key, 'label' => $label, 'cents' => $amounts[$key], 'percent' => $total > 0 ? round($amounts[$key] / $total * 100, 2) : null];
        }

        return ['items' => $items, 'total' => $total, 'complete' => $complete && $includedUnits > 0, 'basis' => 'rankings_appbarber'];
    }

    /** Média dos tickets informados pelo AppBarber, ponderada pelos clientes de cada profissional. */
    private static function weightedTicketAverage(array $reports, string $unit, string $professional): ?int
    {
        $weightedTotal = 0;
        $clientTotal = 0;
        $includedUnits = 0;

        foreach ($reports as $unitId => $sources) {
            if (! isset(self::UNITS[$unitId]) || ($unit !== '' && $unit !== $unitId)) {
                continue;
            }
            $includedUnits++;
            $clientsReport = $sources['clientes_atendidos'] ?? null;
            $ticketReport = $sources['ticket_medio'] ?? null;
            if (! is_array($clientsReport) || ! is_array($ticketReport)
                || ($clientsReport['omitidas'] ?? 0) > 0 || ($ticketReport['omitidas'] ?? 0) > 0) {
                return null;
            }

            $tickets = [];
            foreach ($ticketReport['linhas'] ?? [] as $row) {
                $tickets[(string) ($row['id'] ?? '')] = (int) ($row['valor'] ?? 0);
            }
            foreach ($clientsReport['linhas'] ?? [] as $row) {
                $id = (string) ($row['id'] ?? '');
                if ($professional !== '' && $unitId.':'.$id !== $professional) {
                    continue;
                }
                $clients = (int) ($row['valor'] ?? 0);
                if ($clients === 0) {
                    continue;
                }
                if (! array_key_exists($id, $tickets)) {
                    return null;
                }
                $weightedTotal += $tickets[$id] * $clients;
                $clientTotal += $clients;
            }
        }

        return $includedUnits > 0 && $clientTotal > 0
            ? (int) round($weightedTotal / $clientTotal)
            : null;
    }

    private static function monthlyHistory(array $periods, string $unit, string $professional, string $selectedDate): array
    {
        $columns = [];
        foreach ($periods as $range => $reports) {
            [$from, $to] = explode('_', $range);
            $month = CarbonImmutable::parse($from);
            if ($from !== $month->startOfMonth()->toDateString() || $to !== $month->endOfMonth()->toDateString()) {
                continue;
            }
            $columns[$month->format('Y-m')] = [
                'label' => $month->format('m/Y'),
                'selected' => str_starts_with($selectedDate, $month->format('Y-m')),
                'amounts' => self::monthlyMeasures($reports, $unit, $professional),
            ];
        }

        ksort($columns);

        return $columns;
    }

    private static function monthlyMeasures(array $reports, string $unit, string $professional): array
    {
        $values = [];
        foreach ($reports as $unitId => $sources) {
            if ($unit !== '' && $unit !== $unitId) {
                continue;
            }
            foreach (['profissionais_servicos_quantidade', 'profissionais_produtos_valor', 'clientes_atendidos', 'ticket_medio'] as $metric) {
                if ($professional === '' && in_array($metric, ['clientes_atendidos', 'ticket_medio'], true)) {
                    continue;
                }
                foreach ($sources[$metric]['linhas'] ?? [] as $row) {
                    if (self::isReceptionist($row['nome'] ?? '')) continue;
                    if ($professional === '' || $unitId.':'.$row['id'] === $professional) {
                        $values[$metric] = ($values[$metric] ?? 0) + $row['valor'];
                    }
                }
            }
        }

        $rate = self::servicesPerClient($values['profissionais_servicos_quantidade'] ?? null, $values['clientes_atendidos'] ?? null);
        if ($rate !== null) {
            $values['servicos_por_cliente'] = $rate;
        }
        if (isset($values['ticket_medio'], $values['clientes_atendidos'])) {
            $values['receita_estimada_centavos'] = (int) round($values['ticket_medio'] * $values['clientes_atendidos']);
        }

        return $values;
    }

    private static function selection(mixed $value, array $options, string $default): string
    {
        return is_string($value) && array_key_exists($value, $options) ? $value : $default;
    }

    private static function isReceptionist(mixed $name): bool
    {
        if (! is_string($name)) return false;
        $firstName = preg_split('/\s+/u', mb_strtolower(trim($name)))[0] ?? '';

        return in_array($firstName, ['erica', 'érica'], true);
    }

    public static function servicesPerClient(int|string|null $services, int|string|null $clients): ?string
    {
        return $services !== null && $clients > 0
            ? number_format($services / $clients, 2, '.', '')
            : null;
    }

    public static function formatValue(int|string $value, string $scale): string
    {
        return match ($scale) {
            'centavos' => DashboardFinancialRubrics::currency((int) $value),
            'minutos' => intdiv((int) $value, 60).' h '.((int) $value % 60).' min',
            default => str_contains((string) $value, '.')
                ? rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',')
                : number_format((int) $value, 0, ',', '.'),
        };
    }
}
