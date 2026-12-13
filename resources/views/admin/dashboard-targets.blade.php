@php
    $targets = $analytics['targets'] ?? [];
    if ($summary) {
        $targets = array_slice($targets, 0, 1);
    }
@endphp

@component('admin.dashboard-panel', [
    'id' => $panelId,
    'title' => $summary ? 'Resumo das metas' : 'Cumprimento das metas',
    'detail' => $month ? 'Faturamento bruto · '.$month : 'Faturamento bruto',
    'paired' => $paired ?? false,
])
    <div class="divide-y divide-[#30475b]">
        @forelse ($targets as $target)
            <article class="py-4 first:pt-0 last:pb-0">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-semibold">{{ $target['label'] }}</h3>
                    @if ($target['percent'] !== null)
                        <p class="text-sm font-semibold tabular-nums {{ $target['percent'] >= 100 ? 'text-emerald-300' : 'text-[#edc88e]' }}">
                            {{ $percentage($target['percent']) }} · {{ $target['percent'] >= 100 ? 'Atingida' : 'Abaixo da meta' }}
                        </p>
                    @else
                        @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Cumprimento indisponível'])
                    @endif
                </div>
                <dl class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <div><dt class="text-[#abc0ce]">Meta</dt><dd class="tabular-nums">{{ $money($target['target']) }}</dd></div>
                    <div><dt class="text-[#abc0ce]">Realizado</dt><dd class="tabular-nums">{{ $money($target['actual']) }}</dd></div>
                </dl>
                @if ($target['fill'] !== null)
                    <div role="meter" aria-label="Cumprimento da meta · {{ $target['label'] }}"
                        aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $target['fill'] }}" aria-valuetext="{{ $percentage($target['percent']) }}"
                        class="mt-3 h-2.5 overflow-hidden rounded-full bg-[#3b4f60]">
                        <div class="h-full rounded-full {{ $target['percent'] >= 100 ? 'bg-[#51cdb5]' : 'bg-[#edc88e]' }}"
                            style="width: {{ $target['fill'] }}%"></div>
                    </div>
                @endif
            </article>
        @empty
            @include('admin.dashboard-state', ['tone' => 'unavailable', 'message' => 'Metas indisponíveis.'])
        @endforelse
    </div>
    @if ($summary)
        @slot('shortcut', 'Ver todas as metas')
        @slot('destination', 'cumprimento-metas')
    @endif
@endcomponent
