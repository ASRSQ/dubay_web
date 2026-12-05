<p data-dashboard-state="{{ $tone }}" @class([
    'inline-block max-w-full border px-2.5 py-1.5 text-sm font-medium break-words',
    'rounded-full border-[#32796f] bg-emerald-950 text-emerald-200' => $tone === 'available',
    'rounded-lg border-[#78654b] bg-[#403629] text-[#f0d3aa]' => $tone === 'partial',
    'rounded-full border-[#527087] bg-[#263e54] text-sky-200' => $tone === 'estimated',
    'rounded-lg border-[#975858] bg-red-950 text-red-200' => $tone === 'error',
    'rounded-lg border-[#547085] bg-[#1c3143] text-[#d9e5ed]' => in_array($tone, ['empty', 'unavailable'], true),
    'border-dashed' => in_array($tone, ['empty', 'unavailable'], true),
])>{{ $message }}</p>
