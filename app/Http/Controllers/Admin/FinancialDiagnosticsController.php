<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DubayApi\RealExportSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use JsonException;

final class FinancialDiagnosticsController extends Controller
{
    private const LABELS = [
        'I083' => 'Cartão bruto',
        'I084' => 'Cartão líquido',
        'I085' => 'Taxas de cartão',
        'I088' => 'Recebimentos brutos',
        'I089' => 'Recebimentos líquidos',
        'I090' => 'Despesas do relatório',
    ];

    public function __invoke(): View
    {
        $path = config('dubay.diagnostics_financial_path')
            ?? (app()->environment('staging') ? '/home/dubay_diagnostico_export/financeiro-v1.json' : null);
        $contents = $this->readExport($path, 1_000_001);
        abort_unless(is_string($contents) && strlen($contents) <= 1_000_000, 503);

        try {
            $snapshot = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(503);
        }

        abort_unless(($snapshot['versao'] ?? null) === 1 && ($snapshot['origem'] ?? null) === 'appbarber'
            && is_array($snapshot['indicadores_diarios'] ?? null), 503);

        $rows = collect($snapshot['indicadores_diarios'])
            ->filter(fn ($row) => is_array($row) && ($row['origem'] ?? null) === 'appbarber'
                && is_string($row['indicador'] ?? null) && isset(self::LABELS[$row['indicador']])
                && RealExportSnapshot::isDate($row['data_referencia'] ?? null)
                && (! is_int($row['valor_centavos'] ?? null) || RealExportSnapshot::isTimestamp($row['coletado_em'] ?? null))
                && in_array($row['unidade'] ?? '', ['santa_quiteria', 'sobral'], true))
            ->sortByDesc('data_referencia')
            ->groupBy(['unidade', 'data_referencia']);

        $latest = $rows->flatten(2)
            ->filter(fn (array $row) => is_int($row['valor_centavos'] ?? null))
            ->map(fn (array $row) => CarbonImmutable::parse($row['coletado_em']))->max();

        return view('admin.financial-diagnostics', [
            'groups' => $rows,
            'labels' => self::LABELS,
            'units' => ['santa_quiteria' => 'Santa Quitéria', 'sobral' => 'Sobral'],
            'published' => $snapshot['publicado_em'] ?? null,
            'latest' => $latest?->format('Y-m-d\TH:i:sP'),
            'operation' => $this->operation(),
            'delayed' => $latest === null || $latest->lt(now()->subHours(4)),
        ]);
    }

    private function operation(): array
    {
        $path = config('dubay.diagnostics_operation_path')
            ?? (app()->environment('staging') ? '/home/dubay_diagnostico_export/operacao-v1.json' : null);
        $contents = $this->readExport($path, 64_001);

        if (! is_string($contents) || strlen($contents) > 64_000) {
            return [];
        }

        try {
            $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return ($data['versao'] ?? null) === 1 ? $data : [];
    }

    private function readExport(mixed $path, int $length): string|false
    {
        return is_string($path) && str_starts_with($path, '/') && is_file($path) && is_readable($path)
            ? @file_get_contents($path, length: $length)
            : false;
    }
}
