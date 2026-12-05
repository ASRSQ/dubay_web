<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DubayApi\DubayDataProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function index(Request $request, DubayDataProvider $provider): Response
    {
        // Revalida o ambiente mesmo se o cache de rotas tiver sido gerado localmente.
        abort_unless(app()->environment('local'), 404);

        $scope = ['scope_id' => 'mock-group'];
        $history = $provider->fetch('get_dashboard', $scope);
        $months = collect($history->payload['data'])->pluck('period.month')->unique()->sortDesc()
            ->mapWithKeys(fn (string $month) => [$month => substr($month, 5).'/'.substr($month, 0, 4)])->all();
        $requestedMonth = $request->query('month');
        $invalidMonth = $request->query->has('month')
            && (! is_string($requestedMonth) || ! array_key_exists($requestedMonth, $months));
        $month = $invalidMonth ? null : ($requestedMonth ?? array_key_first($months));
        $selection = [
            'months' => $months,
            'selectedMonth' => $month,
            'monthError' => $invalidMonth && $history->status === 200 ? 'Selecione uma competência disponível.' : null,
        ];
        if ($month === null || $history->status >= 400) {
            $envelope = $invalidMonth && $months ? ['data' => [], 'errors' => []] : $history->payload;
            $data = $this->dashboardData(null, $envelope, $envelope, []);

            return response()->view('admin.dashboard', $data + $selection, $selection['monthError'] ? 422 : $history->status);
        }

        $indicators = $provider->fetch('get_indicators', $scope + ['month' => $month]);
        // get_insights aceita apenas unit_id e client_id. O período vem em cada linha.
        $insights = $provider->fetch('get_insights');
        $trendPayload = $insights->payload;
        if (is_array($trendPayload['data'])) {
            $trendPayload['data'] = array_filter($trendPayload['data'], fn (array $row) => $row['period']['month'] === $month
                && in_array($row['type'], ['growth', 'decline'], true));
        }
        $units = $provider->fetch('get_units');
        $professionals = $provider->fetch('get_professionals');
        $monthly = $provider->fetch('get_dashboard', ['month' => $month]);
        $unitNames = array_column($units->payload['data'] ?? [], 'name', 'id');
        $data = $this->dashboardData($month, $indicators->payload, $trendPayload, $unitNames);
        if ($units->status >= 400) {
            $data['trendNotice'] .= ' Nomes das unidades indisponíveis. '.$this->sourceNotice($units->payload);
        }
        $data['analytics'] = DashboardAnalytics::prepare($month, $history->payload, $monthly->payload, $unitNames,
            $professionals->payload['data'] ?? [], $indicators->payload);
        $data['analyticsNotices'] = array_unique(array_filter(array_map($this->sourceNotice(...), [
            $history->payload, $monthly->payload, $units->payload, $professionals->payload,
        ])));

        return response()->view('admin.dashboard', $data + $selection,
            max($indicators->status, $insights->status, $units->status, $professionals->status, $monthly->status));
    }

    /**
     * Organiza os envelopes de get_indicators (grupo) e get_insights (unidades)
     * para a mesma competência.
     */
    private function dashboardData(?string $month, array $indicators, array $insights, array $unitNames): array
    {
        $definitions = [
            'I007' => ['Faturamento bruto total', 'Cobranças brutas das unidades do grupo na mesma competência.'],
            'I021' => ['Ticket médio por cliente', 'Receita líquida de descontos por cliente atendido no período.'],
            'I040' => ['Atendimentos concluídos', 'Quantidade de visitas realizadas no período.'],
            'I017' => ['Despesas', 'Despesas das unidades no período.'],
            'I018' => ['Comissões', 'Lançamentos de comissão elegíveis no período.'],
        ];

        $rows = collect($indicators['data'] ?? [])
            ->where('scope_id', 'mock-group')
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

    private function sourceNotice(array $envelope, bool $showEmpty = true): string
    {
        if (! empty($envelope['errors'])) {
            return 'Erro na consulta. '.implode(' ', array_column($envelope['errors'], 'message'));
        }

        return implode(' ', array_filter([
            ($envelope['meta']['origin'] ?? null) === 'synthetic' ? 'Dados fictícios do mock oficial.' : null,
            ($envelope['meta']['coverage'] ?? null) === 'partial' ? 'Cobertura parcial.' : null,
            $showEmpty && $envelope['data'] === [] ? 'Sem registros para o recorte consultado.' : null,
        ]));
    }
}
