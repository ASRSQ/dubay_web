<?php

namespace App\Http\Controllers\Barbeiros;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Production data remains empty until an approved data source is provided.
     */
    public function __invoke(): View
    {
        return $this->dashboard();
    }

    /**
     * Local-only demonstration data sourced from the supplied visual examples.
     * The examples have no attendance count, commission, or historical series.
     */
    public function preview(): View
    {
        abort_unless(app()->environment('local'), 404);

        $faturamento = 11555.90;
        $metaMensal = 16200.00;
        $clientesUnicos = 144;
        $servicosRealizados = 277;
        $percentualMeta = round(($faturamento / $metaMensal) * 100, 1);
        $valorRestante = max(0, $metaMensal - $faturamento);
        $ticketMedio = round($faturamento / $clientesUnicos, 2);

        $formatarMoeda = static fn (float $valor): string => 'R$ '.number_format($valor, 2, ',', '.');

        $receitas = [
            ['label' => __('Recorrência'), 'valor' => 6826.70, 'cor' => '#51cdb5'],
            ['label' => __('Avulso'), 'valor' => 2745.00, 'cor' => '#eabb78'],
            ['label' => __('Serviços extras'), 'valor' => 1215.00, 'cor' => '#7cb5e8'],
            ['label' => __('Produtos'), 'valor' => 769.20, 'cor' => '#bba3ed'],
        ];

        $receitas = array_map(function (array $categoria) use ($faturamento, $formatarMoeda): array {
            $categoria['formatado'] = $formatarMoeda($categoria['valor']);
            $categoria['participacao'] = round(($categoria['valor'] / $faturamento) * 100, 1);
            $categoria['largura'] = $categoria['participacao'];

            return $categoria;
        }, $receitas);

        $extras = [
            ['label' => __('Sobrancelhas'), 'quantidade' => 27],
            ['label' => __('Hidratações'), 'quantidade' => 27],
            ['label' => __('Higiene nasal'), 'quantidade' => 2],
            ['label' => __('Botox'), 'quantidade' => 0],
            ['label' => __('Barba terapia'), 'quantidade' => 2],
            ['label' => __('Redutor de volume'), 'quantidade' => 4],
            ['label' => __('Selagem'), 'quantidade' => 0],
        ];

        $maiorQuantidadeExtra = max(array_column($extras, 'quantidade'));
        $extras = array_map(static function (array $extra) use ($maiorQuantidadeExtra): array {
            $extra['largura'] = $maiorQuantidadeExtra > 0
                ? round(($extra['quantidade'] / $maiorQuantidadeExtra) * 100, 1)
                : 0;

            return $extra;
        }, $extras);

        return $this->dashboard([
            'demo' => true,
            'profissional' => 'Aécio',
            'unidade' => 'Santa Quitéria',
            'periodo' => __('Novembro de 2026'),
            'indicadores' => [
                [
                    'label' => __('Faturamento individual'),
                    'value' => $formatarMoeda($faturamento),
                    'detail' => __('Exemplo de faturamento individual.'),
                ],
                [
                    'label' => __('Ticket médio individual'),
                    'value' => $formatarMoeda($ticketMedio),
                    'detail' => __('Faturamento dividido por clientes únicos, conforme a fórmula da referência.'),
                ],
                [
                    'label' => __('Quantidade de atendimentos'),
                    'value' => null,
                    'detail' => __('O exemplo informa clientes únicos, não a quantidade de atendimentos.'),
                ],
                [
                    'label' => __('Quantidade de serviços realizados'),
                    'value' => number_format($servicosRealizados, 0, ',', '.'),
                    'detail' => __('Contagem do exemplo individual.'),
                ],
                [
                    'label' => __('Comissões individuais'),
                    'value' => null,
                    'detail' => __('Esse indicador não consta no exemplo.'),
                ],
                [
                    'label' => __('Evolução do desempenho'),
                    'value' => null,
                    'detail' => __('O exemplo não contém série histórica.'),
                ],
            ],
            'meta' => [
                'valor' => $formatarMoeda($metaMensal),
                'alcancado' => $formatarMoeda($faturamento),
                'percentual' => $percentualMeta,
                'percentual_formatado' => number_format($percentualMeta, 1, ',', '.').'%',
                'restante' => $formatarMoeda($valorRestante),
                'meta_diaria' => null,
                'previsao' => null,
            ],
            'receitas' => $receitas,
            'extras' => $extras,
            'atendimentos_periodo' => null,
            'distribuicao_servicos' => null,
            'ocupacao' => null,
            'comparacao_periodos' => null,
            'historico_desempenho' => null,
        ]);
    }

    private function dashboard(array $dados = []): View
    {
        return view('barbeiros.dashboard', array_merge([
            'carregando' => false,
            'demo' => false,
            'profissional' => null,
            'unidade' => null,
            'periodo' => null,
            'indicadores' => [],
            'meta' => null,
            'receitas' => [],
            'extras' => [],
            'atendimentos_periodo' => null,
            'distribuicao_servicos' => null,
            'ocupacao' => null,
            'comparacao_periodos' => null,
            'historico_desempenho' => null,
        ], $dados));
    }
}
