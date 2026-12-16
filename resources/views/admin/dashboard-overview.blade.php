<section id="visao-geral" aria-label="Visão geral" class="mt-6 min-w-0 scroll-mt-5">
    @if (! empty($professionalRankings))
        @include('admin.dashboard-executive')
    @else
        @include('admin.dashboard-kpis', ['trackId' => 'faixa-indicadores-geral'])
        <div class="mt-6 grid min-w-0 items-stretch gap-4 lg:grid-cols-2">
            @foreach ($dashboardCharts as $chart)
                @include('admin.dashboard-chart', [
                    'chart' => array_replace($chart, ['id' => 'geral-'.$chart['id']]),
                    'summary' => true,
                    'paired' => true,
                ])
            @endforeach
            @include('admin.dashboard-targets', ['panelId' => 'geral-metas', 'summary' => true, 'paired' => true])
            @include('admin.dashboard-ranking', ['panelId' => 'geral-ranking', 'summary' => true, 'paired' => true])
            @include('admin.dashboard-trends', ['panelId' => 'geral-crescimento', 'summary' => true, 'paired' => true])
        </div>
    @endif
</section>
