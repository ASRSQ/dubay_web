<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AdminGoal extends Model
{
    public const UNITS = [
        'todas' => 'Empresa · todas as unidades',
        'santa_quiteria' => 'Santa Quitéria',
        'sobral' => 'Sobral',
    ];

    public const METRICS = [
        'clientes_atendidos' => ['label' => 'Clientes atendidos', 'unit' => 'clientes', 'step' => '1'],
        'ticket_medio' => ['label' => 'Ticket médio', 'unit' => 'R$', 'step' => '0.01'],
        'receita_meta' => ['label' => 'Receita total', 'unit' => 'R$', 'step' => '0.01'],
        'recorrencia_valor_meta' => ['label' => 'Receita de recorrência', 'unit' => 'R$', 'step' => '0.01'],
        'extras_valor_meta' => ['label' => 'Receita de serviços extras', 'unit' => 'R$', 'step' => '0.01'],
        'produtos_valor_meta' => ['label' => 'Receita de produtos', 'unit' => 'R$', 'step' => '0.01'],
        'avulsos_valor_meta' => ['label' => 'Receita de serviços avulsos', 'unit' => 'R$', 'step' => '0.01'],
        'servicos_quantidade' => ['label' => 'Serviços realizados', 'unit' => 'serviços', 'step' => '1'],
        'servicos_por_cliente' => ['label' => 'Serviços por cliente', 'unit' => 'serviços', 'step' => '0.01'],
        'ativacoes_quantidade' => ['label' => 'Ativações realizadas', 'unit' => 'ativações', 'step' => '1'],
        'recorrencia_participacao' => ['label' => 'Recorrência', 'unit' => '%', 'step' => '0.1'],
        'extras_participacao' => ['label' => 'Serviços extras', 'unit' => '%', 'step' => '0.1'],
        'produtos_participacao' => ['label' => 'Produtos', 'unit' => '%', 'step' => '0.1'],
        'avulsos_participacao' => ['label' => 'Serviços avulsos', 'unit' => '%', 'step' => '0.1'],
    ];

    public const PERCENT_METRICS = [
        'recorrencia_participacao', 'extras_participacao', 'produtos_participacao', 'avulsos_participacao',
    ];

    public const INTEGER_METRICS = ['clientes_atendidos', 'servicos_quantidade', 'ativacoes_quantidade'];

    protected $fillable = ['unit_id', 'period', 'professional_key', 'metric_key', 'target_value'];

    protected function casts(): array
    {
        return ['target_value' => 'decimal:2'];
    }
}
