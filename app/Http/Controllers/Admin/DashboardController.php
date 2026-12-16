<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DubayApi\DubayDataProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function index(Request $request, DubayDataProvider $provider): Response
    {
        if (config('dubay.data_driver') === 'real') {
            return $this->realDashboard($request, $provider);
        }

        $units = $provider->fetch('get_units');
        $unitNames = array_column($units->payload['data'] ?? [], 'name', 'id');
        $requestedUnit = $request->query('unit_id');
        $invalidUnit = $requestedUnit !== null && $requestedUnit !== ''
            && (! is_string($requestedUnit) || ! array_key_exists($requestedUnit, $unitNames));
        $unitId = $invalidUnit || $requestedUnit === '' ? null : $requestedUnit;
        $unitFilters = $unitId === null ? [] : ['unit_id' => $unitId];
        $scope = ['scope_id' => $unitId ?? 'mock-group'];

        // O calendário do grupo mantém a competência selecionável mesmo se a unidade não tiver dados no mês.
        $groupHistory = $provider->fetch('get_dashboard', ['scope_id' => 'mock-group']);
        $months = collect($groupHistory->payload['data'])->pluck('period.month')->unique()->sortDesc()
            ->mapWithKeys(fn (string $month) => [$month => substr($month, 5).'/'.substr($month, 0, 4)])->all();
        $requestedMonth = $request->query('month');
        $invalidMonth = $request->query->has('month')
            && (! is_string($requestedMonth) || ! array_key_exists($requestedMonth, $months));
        $month = $invalidMonth ? null : ($requestedMonth ?? array_key_first($months));
        $selection = [
            'months' => $months,
            'selectedMonth' => $month,
            'unitOptions' => $unitNames,
            'selectedUnit' => $unitId,
            'scopeLabel' => $invalidUnit ? 'Unidade indisponível' : ($unitNames[$unitId] ?? 'Visão consolidada'),
            'monthError' => $invalidMonth && $groupHistory->status === 200 ? 'Selecione uma competência disponível.' : null,
            'unitError' => $invalidUnit && $units->status === 200 ? 'Selecione uma unidade disponível.' : null,
            'filterNotice' => $this->sourceNotice($units->payload),
            'simulated' => $this->isSimulated($units->payload, $groupHistory->payload),
        ];
        if ($month === null || $invalidUnit || $groupHistory->status >= 400) {
            $status = max($groupHistory->status, $units->status);
            $envelope = $groupHistory->status >= 400
                ? $groupHistory->payload
                : ['data' => [], 'errors' => []];
            if ($status < 400 && ($selection['monthError'] || $selection['unitError'])) {
                $status = 422;
            }
            $data = $this->dashboardData(null, $envelope, $envelope, [], $unitId);

            return response()->view('admin.dashboard', $data + $selection, $status);
        }

        $history = $unitId === null ? $groupHistory : $provider->fetch('get_dashboard', $scope);
        $indicators = $provider->fetch('get_indicators', $scope + ['month' => $month]);
        // get_insights aceita apenas unit_id e client_id. O período vem em cada linha.
        $insights = $provider->fetch('get_insights', $unitFilters);
        $trendPayload = $insights->payload;
        if (is_array($trendPayload['data'])) {
            $trendPayload['data'] = array_filter($trendPayload['data'], fn (array $row) => $row['period']['month'] === $month
                && in_array($row['type'], ['growth', 'decline'], true));
        }
        $professionals = $provider->fetch('get_professionals', $unitFilters);
        $monthly = $provider->fetch('get_dashboard', ['month' => $month]);
        $data = $this->dashboardData($month, $indicators->payload, $trendPayload, $unitNames, $unitId);
        $data['analytics'] = DashboardAnalytics::prepare($month, $history->payload, $monthly->payload, $unitNames,
            $professionals->payload['data'] ?? [], $indicators->payload, $unitId);
        $analyticsSources = [$groupHistory->payload, $history->payload, $monthly->payload, $professionals->payload];
        $data['analyticsNotices'] = array_unique(array_filter(array_map($this->sourceNotice(...), $analyticsSources)), SORT_REGULAR);
        $data['simulated'] = $this->isSimulated($units->payload, $indicators->payload, $insights->payload, ...$analyticsSources);

        return response()->view('admin.dashboard', $data + $selection,
            max($history->status, $indicators->status, $insights->status, $units->status, $professionals->status, $monthly->status));
    }

    private function realDashboard(Request $request, DubayDataProvider $provider): Response
    {
        $publication = $provider->fetch('get_indicators');
        $meta = $publication->payload['meta'];
        $months = DashboardFinancialRubrics::months($meta['period'] ?? null);
        $unitNames = [];
        $filterNotice = null;
        if ($publication->status === 200) {
            $units = $provider->fetch('get_units');
            $unitNames = array_column($units->payload['data'] ?? [], 'name', 'id');
            if ($units->status !== 200) {
                foreach (array_column($publication->payload['data'], 'unit_id') as $id) {
                    $unitNames[$id] = $id;
                }
                $filterNotice = ['tone' => 'partial', 'message' => 'Catálogo de unidades indisponível. O filtro usa os códigos presentes na publicação.'];
            }
        }

        $requestedMonth = $request->query('month');
        $requestedUnit = $request->query('unit_id');
        $validSource = $publication->status === 200;
        $invalidMonth = $validSource && $request->query->has('month')
            && (! is_string($requestedMonth) || ! array_key_exists($requestedMonth, $months));
        $invalidUnit = $validSource && $requestedUnit !== null && $requestedUnit !== ''
            && (! is_string($requestedUnit) || ! array_key_exists($requestedUnit, $unitNames));
        $month = $invalidMonth ? null : ($validSource ? ($requestedMonth ?? array_key_first($months)) : null);
        $unitId = $validSource && ! $invalidUnit && $requestedUnit !== '' ? $requestedUnit : null;
        $query = $request->query();
        $customPeriod = ($query['from'] ?? '') !== '' || ($query['to'] ?? '') !== '';
        $dateValidator = Validator::make($query, [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = is_string($query['from'] ?? null) ? $query['from'] : '';
        $to = is_string($query['to'] ?? null) ? $query['to'] : '';
        $invalidDates = $customPeriod && ($dateValidator->fails()
            || ($validSource && ($from < $meta['period']['from'] || $to > $meta['period']['to']))
            || ($to > date('Y-m-d', strtotime($from.' +365 days'))));
        $rubricOptions = DashboardFinancialRubrics::labels();
        $rubric = $query['indicator_id'] ?? '';
        $invalidRubric = $rubric !== '' && (! is_string($rubric) || ! isset($rubricOptions[$rubric]));
        $selection = [
            'months' => $months,
            'selectedMonth' => $month,
            'unitOptions' => $unitNames,
            'selectedUnit' => $unitId,
            'scopeLabel' => $invalidUnit ? 'Unidade indisponível' : ($unitNames[$unitId] ?? 'Todas as unidades'),
            'monthError' => $invalidMonth ? 'Selecione uma competência disponível.' : null,
            'unitError' => $invalidUnit ? 'Selecione uma unidade disponível.' : null,
            'filterNotice' => $filterNotice,
            'publishedPeriod' => $meta['period'] ?? null,
            'from' => $from,
            'to' => $to,
            'dateError' => $invalidDates ? 'Informe um intervalo de até 366 dias dentro do período publicado.' : null,
            'rubricOptions' => $rubricOptions,
            'selectedRubric' => $invalidRubric ? '' : $rubric,
            'rubricError' => $invalidRubric ? 'Selecione um indicador disponível.' : null,
            'simulated' => false,
        ];

        $empty = ['data' => [], 'errors' => []];
        $data = $this->dashboardData($month, $empty, $empty, [], $unitId);
        $data['indicatorNotice'] = ['tone' => 'unavailable', 'message' => 'KPIs comerciais sem fonte real validada para este painel.'];
        $data['financialRubrics'] = [];
        $data['professionalRankings'] = DashboardProfessionalRankings::prepare($request, $unitId);
        if (! $validSource) {
            $data['financialNotice'] = ['tone' => 'error', 'message' => 'Exportação financeira indisponível.'];

            return response()->view('admin.dashboard', $data + $selection, $publication->status);
        }
        if ($invalidMonth || $invalidUnit || $invalidDates || $invalidRubric || $month === null) {
            $data['financialNotice'] = ['tone' => 'unavailable', 'message' => 'Selecione um recorte válido para consultar as rubricas.'];

            return response()->view('admin.dashboard', $data + $selection, 422);
        }

        $includedUnits = $unitId === null ? $unitNames : [$unitId => $unitNames[$unitId]];
        $data['financialRubrics'] = DashboardFinancialRubrics::prepare(
            $month, $publication->payload, $includedUnits,
            $customPeriod ? ['from' => $from, 'to' => $to] : null,
            $rubric === '' ? null : $rubric,
        );

        return response()->view('admin.dashboard', $data + $selection);
    }

    /**
     * Organiza os envelopes de indicadores e insights para o recorte escolhido.
     */
    private function dashboardData(?string $month, array $indicators, array $insights, array $unitNames, ?string $unitId): array
    {
        $definitions = [
            ($unitId === null ? 'I007' : 'I006') => ['Faturamento bruto total', $unitId === null
                ? 'Cobranças brutas das unidades do grupo na mesma competência.'
                : 'Cobranças brutas da unidade no período.'],
            'I021' => ['Ticket médio por cliente', 'Receita líquida de descontos por cliente atendido no período.'],
            'I040' => ['Atendimentos concluídos', 'Quantidade de visitas realizadas no período.'],
            'I017' => ['Despesas', $unitId === null ? 'Despesas das unidades no período.' : 'Despesas da unidade no período.'],
            'I018' => ['Comissões', 'Lançamentos de comissão elegíveis no período.'],
        ];

        $rows = collect($indicators['data'] ?? [])
            ->where('scope_id', $unitId ?? 'mock-group')
            ->where('period.month', $month)
            ->keyBy('indicator_id');

        $cards = [];
        foreach ($definitions as $id => [$title, $description]) {
            $row = $rows->get($id);
            $state = $this->availability($indicators, $row);
            $value = $row['value'] ?? null;
            $formatted = null;
            if ($state['readable'] && is_int($value)) {
                $formatted = $id === 'I040'
                    ? number_format($value, 0, ',', '.')
                    : 'R$ '.number_format($value / 100, 2, ',', '.');
            }
            $cards[] = [
                'id' => $id,
                'title' => $title,
                'description' => $description,
                'value' => $formatted,
                'state' => $state['label'],
                'reason' => match ($reason = $row['reason'] ?? null) {
                    'missing_unit_coverage' => 'Faltam dados de unidade para compor o total.',
                    'not_available_for_scope_or_fixture' => 'Sem dados para este escopo ou conjunto de exemplo.',
                    default => $reason,
                },
                'estimated' => ($row['origin'] ?? null) === 'estimated',
                'sourceAvailability' => $row['appbarber_availability'] ?? null,
            ];
        }

        $trends = [];
        foreach ($insights['data'] ?? [] as $insight) {
            $value = $insight['value'];
            $trends[] = [
                'unit' => $unitNames[$insight['unit_id']] ?? $insight['unit_id'],
                'value' => ($value > 0 ? '+' : '').number_format($value, 2, ',', '.').'%',
                'number' => $value,
                'direction' => $value <=> 0,
            ];
        }

        return [
            'cards' => $cards,
            'month' => $month ? substr($month, 5).'/'.substr($month, 0, 4) : null,
            'indicatorNotice' => $this->sourceNotice($indicators),
            'trendNotice' => $this->sourceNotice($insights, showEmpty: false),
            'trends' => $trends,
            'trendScale' => max([1, ...array_map(abs(...), array_column($trends, 'number'))]),
        ];
    }

    private function availability(array $envelope, ?array $row): array
    {
        $status = $row['status'] ?? 'unavailable';
        $label = match (true) {
            ! empty($envelope['errors']) => 'Erro na consulta',
            $status === 'partial' => 'Cobertura parcial',
            $status === 'available' => 'Disponível',
            default => 'Indisponível',
        };

        return [
            'label' => $label,
            'readable' => empty($envelope['errors']) && in_array($status, ['available', 'partial'], true),
        ];
    }

    private function isSimulated(array ...$sources): bool
    {
        return array_any($sources, fn ($source) => ($source['meta']['origin'] ?? null) === 'synthetic');
    }

    private function sourceNotice(array $envelope, bool $showEmpty = true): ?array
    {
        $empty = $showEmpty && $envelope['data'] === [];

        return match (true) {
            ! empty($envelope['errors']) => [
                'tone' => 'error', 'message' => 'Erro na consulta. '.implode(' ', array_column($envelope['errors'], 'message')),
            ],
            ($envelope['meta']['coverage'] ?? null) === 'partial' => [
                'tone' => 'partial', 'message' => $empty ? 'Cobertura parcial. Sem registros para o recorte consultado.' : 'Cobertura parcial.',
            ],
            $empty => ['tone' => 'empty', 'message' => 'Sem registros para o recorte consultado.'],
            default => null,
        };
    }
}
