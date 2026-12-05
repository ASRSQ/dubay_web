<section aria-labelledby="{{ $id }}" @class([
    'flex min-w-0 scroll-mt-5 flex-col gap-4 rounded-xl border border-[#2c4558] bg-[#162638] p-4 sm:p-5',
    'lg:grid lg:row-span-3 lg:grid-rows-subgrid' => ($paired ?? false) && isset($destination, $shortcut),
    'lg:grid lg:row-span-2 lg:grid-rows-subgrid' => ($paired ?? false) && ! isset($destination, $shortcut),
])>
    <header class="flex min-w-0 flex-col gap-1 border-b border-[#30475b] pb-3">
        <h2 id="{{ $id }}" class="text-xl leading-tight font-semibold">{{ $title }}</h2>
        @if ($detail)
            <p class="text-sm text-[#abc0ce]">{{ $detail }}</p>
        @endif
    </header>
    <div class="flex min-w-0 flex-1 flex-col gap-4">
        {{ $slot }}
    </div>
    @isset($destination, $shortcut)
        <footer class="mt-auto border-t border-[#30475b] pt-3 text-sm">
            <a href="#{{ $destination }}" data-dashboard-tab-link
                class="inline-flex items-center gap-1 rounded-sm font-medium text-[#edc88e] hover:underline focus-visible:outline-[#edc88e]">
                {{ $shortcut }} <span aria-hidden="true">→</span>
            </a>
        </footer>
    @endisset
</section>
