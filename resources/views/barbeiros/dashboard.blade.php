<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Painel do barbeiro') }}</title>
    @vite('resources/css/barbeiros/dashboard.css')
</head>
<body class="barbeiros-body">
    <main class="barbeiros-dashboard">
        <div class="barbeiros-page">
            <header class="barbeiros-header">
                <div>
                    <p class="barbeiros-eyebrow">{{ __('Área profissional') }}</p>
                    <h1 class="barbeiros-title">{{ __('Painel do barbeiro') }}</h1>
                    @if ($demo)
                        <p class="barbeiros-description">
                            {{ $profissional }} · {{ $unidade }} · {{ $periodo }}
                        </p>
                    @else
                        <p class="barbeiros-description">{{ __('Acompanhe seus resultados e informações profissionais.') }}</p>
                    @endif
                </div>

                @if ($demo)
                    <span class="barbeiros-demo-badge">{{ __('Dados simulados · prévia local') }}</span>
                @endif
            </header>

            @if ($carregando)
                <section class="barbeiros-loading" role="status" aria-live="polite">
                    <span class="barbeiros-loading-mark" aria-hidden="true"></span>
                    <span>{{ __('Carregando indicadores') }}</span>
                </section>
            @elseif ($demo)
                <section class="barbeiros-indicators" aria-label="{{ __('Indicadores profissionais') }}">
                    @foreach ($indicadores as $indicador)
                        <article class="barbeiros-card">
                            <h2 class="barbeiros-card-title">{{ $indicador['label'] }}</h2>
                            <p class="barbeiros-card-value">
                                {{ is_null($indicador['value']) ? __('Não informado') : $indicador['value'] }}
                            </p>
                            @if (!empty($indicador['detail']))
                                <p class="barbeiros-card-detail">{{ $indicador['detail'] }}</p>
                            @endif
                        </article>
                    @endforeach
                </section>

                @if ($meta)
                    <section class="barbeiros-section" aria-labelledby="barbeiros-meta-title">
                        <div class="barbeiros-section-heading">
                            <div>
                                <h2 class="barbeiros-section-title" id="barbeiros-meta-title">{{ __('Acompanhamento da meta mensal') }}</h2>
                                <p class="barbeiros-section-description">{{ __('Resultado individual no período de referência.') }}</p>
                            </div>
                        </div>

                        <div class="barbeiros-panel barbeiros-goal-panel">
                            <div class="barbeiros-goal-values">
                                <div class="barbeiros-goal-item">
                                    <span>{{ __('Meta mensal') }}</span>
                                    <strong>{{ $meta['valor'] }}</strong>
                                </div>
                                <div class="barbeiros-goal-item">
                                    <span>{{ __('Valor alcançado') }}</span>
                                    <strong>{{ $meta['alcancado'] }}</strong>
                                </div>
                                <div class="barbeiros-goal-item">
                                    <span>{{ __('Percentual de cumprimento') }}</span>
                                    <strong>{{ $meta['percentual_formatado'] }}</strong>
                                </div>
                                <div class="barbeiros-goal-item">
                                    <span>{{ __('Valor restante') }}</span>
                                    <strong>{{ $meta['restante'] }}</strong>
                                </div>
                            </div>

                            <div class="barbeiros-progress-row">
                                <span>{{ __('Progresso da meta') }}</span>
                                <span>{{ $meta['percentual_formatado'] }}</span>
                            </div>
                            <div class="barbeiros-progress-track" role="progressbar"
                                aria-label="{{ __('Percentual de cumprimento da meta mensal') }}"
                                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $meta['percentual']) }}">
                                <span class="barbeiros-progress-fill" style="width: {{ min(100, $meta['percentual']) }}%"></span>
                            </div>

                            <div class="barbeiros-goal-footnotes">
                                <p><span>{{ __('Meta diária necessária') }}</span><strong>{{ $meta['meta_diaria'] ?? __('Não informado') }}</strong></p>
                                <p><span>{{ __('Previsão de fechamento') }}</span><strong>{{ $meta['previsao'] ?? __('Não informado') }}</strong></p>
                            </div>
                        </div>
                    </section>
                @endif

                <section class="barbeiros-section" aria-labelledby="barbeiros-charts-title">
                    <div class="barbeiros-section-heading">
                        <div>
                            <h2 class="barbeiros-section-title" id="barbeiros-charts-title">{{ __('Produtividade e serviços extras') }}</h2>
                            <p class="barbeiros-section-description">{{ __('Visualização das contagens e receitas disponíveis no exemplo.') }}</p>
                        </div>
                    </div>

                    <div class="barbeiros-chart-grid">
                        <article class="barbeiros-panel">
                            <h3 class="barbeiros-panel-title">{{ __('Composição da receita por categoria') }}</h3>
                            @if (count($receitas))
                                <div class="barbeiros-chart-list" role="img" aria-label="{{ __('Participação da receita por categoria') }}">
                                    @foreach ($receitas as $categoria)
                                        <div class="barbeiros-chart-item">
                                            <div class="barbeiros-chart-caption">
                                                <span>{{ $categoria['label'] }}</span>
                                                <strong>{{ $categoria['formatado'] }} · {{ number_format($categoria['participacao'], 1, ',', '.') }}%</strong>
                                            </div>
                                            <div class="barbeiros-chart-track">
                                                <span class="barbeiros-chart-fill" style="--barbeiros-chart-width: {{ $categoria['largura'] }}%; --barbeiros-chart-color: {{ $categoria['cor'] }}"></span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="barbeiros-chart-note">{{ __('O exemplo traz valores de receita por categoria, não quantidades de serviços por categoria.') }}</p>
                            @else
                                <p class="barbeiros-empty-inline">{{ __('Não há composição de receita disponível.') }}</p>
                            @endif
                        </article>

                        <article class="barbeiros-panel">
                            <h3 class="barbeiros-panel-title">{{ __('Serviços extras por tipo') }}</h3>
                            @if (count($extras))
                                <div class="barbeiros-chart-list" role="img" aria-label="{{ __('Quantidade de serviços extras por tipo') }}">
                                    @foreach ($extras as $extra)
                                        <div class="barbeiros-chart-item">
                                            <div class="barbeiros-chart-caption">
                                                <span>{{ $extra['label'] }}</span>
                                                <strong>{{ number_format($extra['quantidade'], 0, ',', '.') }}</strong>
                                            </div>
                                            <div class="barbeiros-chart-track">
                                                <span class="barbeiros-chart-fill barbeiros-chart-fill-gold" style="--barbeiros-chart-width: {{ $extra['largura'] }}%"></span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="barbeiros-empty-inline">{{ __('Não há contagens de serviços extras disponíveis.') }}</p>
                            @endif
                        </article>

                        <article class="barbeiros-panel">
                            <h3 class="barbeiros-panel-title">{{ __('Evolução do desempenho') }}</h3>
                            @if ($historico_desempenho)
                                <div class="barbeiros-chart-list">
                                    @foreach ($historico_desempenho as $ponto)
                                        <div class="barbeiros-chart-item">
                                            <div class="barbeiros-chart-caption"><span>{{ $ponto['periodo'] }}</span><strong>{{ $ponto['valor'] }}</strong></div>
                                            <div class="barbeiros-chart-track"><span class="barbeiros-chart-fill" style="--barbeiros-chart-width: {{ $ponto['largura'] }}%"></span></div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="barbeiros-empty-inline">{{ __('O exemplo não contém histórico para desenhar uma evolução.') }}</p>
                            @endif
                        </article>

                        <article class="barbeiros-panel">
                            <h3 class="barbeiros-panel-title">{{ __('Atendimentos por período') }}</h3>
                            @if ($atendimentos_periodo)
                                <div class="barbeiros-chart-list">
                                    @foreach ($atendimentos_periodo as $periodoAtendimentos)
                                        <div class="barbeiros-chart-item">
                                            <div class="barbeiros-chart-caption"><span>{{ $periodoAtendimentos['periodo'] }}</span><strong>{{ $periodoAtendimentos['quantidade'] }}</strong></div>
                                            <div class="barbeiros-chart-track"><span class="barbeiros-chart-fill" style="--barbeiros-chart-width: {{ $periodoAtendimentos['largura'] }}%"></span></div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="barbeiros-empty-inline">{{ __('A referência não divide os atendimentos por período.') }}</p>
                            @endif
                        </article>
                    </div>

                    <div class="barbeiros-data-notes">
                        <article class="barbeiros-panel barbeiros-data-note">
                            <h3 class="barbeiros-panel-title">{{ __('Distribuição dos serviços') }}</h3>
                            <p>{{ $distribuicao_servicos ?? __('As categorias do exemplo detalham receita, não quantidade de serviços realizados.') }}</p>
                        </article>
                        <article class="barbeiros-panel barbeiros-data-note">
                            <h3 class="barbeiros-panel-title">{{ __('Ocupação') }}</h3>
                            <p>{{ $ocupacao ?? __('Não há dados de agenda ou capacidade no exemplo.') }}</p>
                        </article>
                        <article class="barbeiros-panel barbeiros-data-note">
                            <h3 class="barbeiros-panel-title">{{ __('Comparação com períodos anteriores') }}</h3>
                            <p>{{ $comparacao_periodos ?? __('Não há resultados de períodos anteriores no exemplo.') }}</p>
                        </article>
                    </div>
                </section>
            @else
                <section class="barbeiros-empty" role="status">
                    <h2 class="barbeiros-empty-title">{{ __('Indicadores indisponíveis') }}</h2>
                    <p>{{ __('Não há dados profissionais disponíveis para exibição no momento.') }}</p>
                </section>
            @endif
        </div>
    </main>
</body>
</html>
