<section id="analise-financeira" aria-label="Análise financeira" class="mt-6 min-w-0 scroll-mt-5">
    @if (! empty($financialRubrics['units']))
        @include('admin.dashboard-financial-summary')
    @elseif (isset($analytics))
        <div class="grid min-w-0 items-stretch gap-4 lg:grid-cols-2">
            @foreach (['comparison', 'composition'] as $chartKey)
                @include('admin.dashboard-chart', ['chart' => $dashboardCharts[$chartKey], 'paired' => true])
            @endforeach
        </div>
    @else
        @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Análise financeira indisponível.'])
    @endif
</section>

<section id="ranking-profissionais" aria-label="Ranking" class="mt-6 min-w-0 scroll-mt-5">
    @isset($professionalRankings)
        @include('admin.dashboard-real-ranking')
        @include('admin.dashboard-kpis', ['trackId' => 'faixa-indicadores'])
    @else
        @include('admin.dashboard-ranking', ['panelId' => 'titulo-ranking-profissionais', 'summary' => false])
    @endisset
</section>

<section id="cumprimento-metas" aria-label="Metas" class="mt-6 min-w-0 scroll-mt-5">
    @include('admin.dashboard-targets', ['panelId' => 'titulo-cumprimento-metas', 'summary' => false])
</section>
