<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel administrativo · Dubay</title>
    @vite('resources/css/app.css')
    @vite('resources/js/admin/dashboard.js')
    <style>
        :root {
            --dubay-blue: #082754;
            --dubay-blue-dark: #061c3c;
            --dubay-blue-light: #315887;
            --dubay-gold: #c9a45c;
            --dubay-gold-dark: #9c7836;
            --dubay-gold-light: #f0dfb8;
            --dubay-off-white: #f4f3ef;
            --dubay-white: #ffffff;
            --dubay-muted: #63738a;
            --dubay-line: #e2e5e9;
            --dubay-font-display: Georgia, 'Times New Roman', serif;
        }
        html { scroll-behavior: smooth; background: var(--dubay-off-white); }
        body { background: var(--dubay-off-white) !important; color: var(--dubay-blue-dark) !important; font-family: 'Instrument Sans', Arial, sans-serif; }
        .dubay-shell { min-height:100vh; display:grid; grid-template-columns:210px minmax(0,1fr); background:var(--dubay-off-white); }
        .dubay-sidebar { position:sticky; top:0; height:100vh; padding:1.25rem 1rem; background:var(--dubay-blue); color:white; }
        .dubay-brand { border-bottom:1px solid #ffffff2a; padding:.25rem .4rem 1.1rem; }
        .dubay-brand p:first-child { color:var(--dubay-gold-light)!important; font-family:var(--dubay-font-display); }
        .dubay-sidebar nav > p { margin:1.6rem .5rem .65rem; color:#c9d3e2; font-size:.65rem; letter-spacing:.14em; }
        .dubay-unit-list { display:grid; gap:.3rem; padding:0; list-style:none; }
        .dubay-unit-list a { display:block; padding:.62rem .7rem; color:#e9eef5; border:1px solid transparent; border-radius:.3rem; font-size:.83rem; }
        .dubay-unit-list a:hover,.dubay-unit-list a:focus-visible { color:white; border-color:#ffffff60; }
        .dubay-unit-list a[aria-current="page"] { color:var(--dubay-blue); background:var(--dubay-gold-light); }
        .dubay-content { width:100%; min-width:0; padding:0 1.4rem 2rem; color: var(--dubay-blue-dark); }
        .dubay-content h1, .dubay-content h2, .dubay-content h3 { color: var(--dubay-blue); }
        .dubay-content [class*="text-[#abc0ce]"], .dubay-content [class*="text-[#c4d2dd]"] { color: var(--dubay-muted) !important; }
        .dubay-content [class*="bg-[#162638]"], .dubay-content [class*="bg-[#213244]"], .dubay-content [class*="bg-[#1e3245]"] { background: var(--dubay-white) !important; }
        .dubay-content [class*="border-[#30475b]"], .dubay-content [class*="border-[#3a5264]"] { border-color: var(--dubay-line) !important; }
        .dubay-content .text-[#edc88e] { color: var(--dubay-gold-dark) !important; }
        .dubay-content .bg-[#edc88e] { background: var(--dubay-gold) !important; }
        .dubay-kpi-scroll { width:100%; min-width:0; max-width:100%; overflow-x:auto; overscroll-behavior-x:contain; }
        .dubay-kpi-scroll > table { width:max-content; max-width:none; }
        .dubay-kpi-tile, .dubay-kpi-panel { background: var(--dubay-white); border-color: var(--dubay-line); border-radius: .45rem; box-shadow: 0 2px 8px #0827540a; }
        .dubay-overview-title { display:flex; align-items:end; justify-content:space-between; gap:1rem; margin:1.15rem 0 .7rem; }
        .dubay-overview-title p { margin:0 0 .2rem; color:var(--dubay-muted); font-size:.62rem; letter-spacing:.12em; }
        .dubay-overview-title h2 { margin:0; color:var(--dubay-blue); font-size:1.35rem; font-weight:700; }
        .dubay-overview-period { color:var(--dubay-muted); font-size:.72rem; }
        .dubay-overview-period-block { display:grid; justify-items:end; gap:.3rem; }
        .dubay-overview-date-filter { align-items:end; gap:.4rem; }
        .dubay-overview-date-filter label { flex:0 1 8rem; min-width:7rem; color:var(--dubay-muted); font-size:.62rem; }
        .dubay-overview-date-filter input { min-height:30px; padding:.25rem .4rem; font-size:.68rem; }
        .dubay-overview-date-filter button { min-height:30px; padding:.3rem .55rem; font-size:.65rem; }
        .dubay-overview-date-filter .dubay-calendar-reset { align-self:center; color:var(--dubay-muted); font-size:.62rem; }
        .dubay-overview-kpis { display:grid; grid-template-columns:1.35fr repeat(3,minmax(0,1fr)); gap:.7rem; }
        .dubay-overview-kpis article,.dubay-overview-card { min-width:0; padding:1rem; border:1px solid var(--dubay-line); border-radius:7px; background:white; }
        .dubay-overview-kpis article > span { display:block; color:var(--dubay-muted); font-size:.7rem; }
        .dubay-overview-kpis article > strong { display:block; margin:.35rem 0; color:var(--dubay-blue); font-size:1.45rem; line-height:1.15; font-variant-numeric:tabular-nums; }
        .dubay-overview-kpis article > small { display:block; color:var(--dubay-muted); font-size:.65rem; }
        .dubay-overview-kpis .dubay-overview-revenue { display:flex; flex-direction:column; justify-content:center; background:var(--dubay-blue); }
        .dubay-overview-revenue > span { color:#d8bf86!important; font-size:.62rem!important; letter-spacing:.1em; }
        .dubay-overview-revenue > strong { color:white!important; font-size:1.65rem!important; }
        .dubay-overview-revenue > small { color:#dbe4ef!important; }
        .dubay-overview-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.7rem; margin-top:.7rem; }
        .dubay-overview-card { min-height:10.4rem; }
        .dubay-overview-card h3 { margin:0; color:var(--dubay-blue); font-size:.9rem; font-weight:700; }
        .dubay-overview-card > p { margin:.15rem 0 .75rem; color:var(--dubay-muted); font-size:.68rem; }
        .dubay-overview-unavailable { display:flex; min-height:6rem; align-items:center; gap:1rem; color:var(--dubay-muted); font-size:.78rem; }
        .dubay-overview-unavailable small { font-size:.67rem; }
        .dubay-mix-visual { display:grid; grid-template-columns:minmax(11.5rem,.9fr) minmax(0,1.25fr); align-items:center; gap:1.15rem; min-height:13rem; }
        .dubay-mix-donut { position:relative; width:100%; height:12rem; min-width:0; }
        .dubay-mix-donut canvas { width:100%!important; height:100%!important; }
        .dubay-mix-donut > div { position:absolute; inset:0; display:grid; align-content:center; justify-items:center; gap:.12rem; padding:1.75rem; pointer-events:none; text-align:center; }
        .dubay-mix-donut > div strong { color:var(--dubay-blue); font-size:clamp(.85rem,1.15vw,1.05rem); line-height:1.1; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .dubay-mix-donut > div small { color:var(--dubay-muted); font-size:.55rem; line-height:1.2; }
        .dubay-mix-donut > div small:first-child { color:var(--dubay-gold-dark); font-size:.48rem; font-weight:700; letter-spacing:.12em; }
        .dubay-mix-legend { display:grid; gap:.65rem; margin:0; padding:0; list-style:none; }
        .dubay-mix-legend li { display:grid; grid-template-columns:10px minmax(4rem,1fr) auto auto; align-items:center; gap:.45rem; font-size:.67rem; }
        .dubay-mix-legend i { width:9px; height:9px; border-radius:50%; box-shadow:0 0 0 3px #f4f6f8; }
        .dubay-mix-legend span { color:var(--dubay-muted); }
        .dubay-mix-legend strong { color:var(--dubay-blue); font-size:.67rem; font-variant-numeric:tabular-nums; }
        .dubay-mix-legend small { min-width:2.8rem; color:var(--dubay-muted); text-align:right; font-size:.61rem; }
        .dubay-mix-note { margin-top:.7rem!important; color:var(--dubay-muted); font-size:.62rem!important; line-height:1.45; }
        .dubay-mix-bars { display:grid; gap:.9rem; margin-top:1.35rem; }
        .dubay-mix-bar-row { display:grid; grid-template-columns:6.3rem minmax(0,1fr) 2.8rem 4.5rem; align-items:center; gap:.5rem; font-size:.63rem; }
        .dubay-mix-bar-row > span { color:var(--dubay-muted); }
        .dubay-mix-bar-row > div { position:relative; height:8px; background:#f1f2f4; border-radius:8px; }
        .dubay-mix-bar-row i { display:block; height:100%; border-radius:8px; }
        .dubay-mix-bar-row b { position:absolute; top:-3px; height:14px; width:2px; background:var(--dubay-blue); box-shadow:0 0 0 1px white; }
        .dubay-mix-bar-row > strong { color:var(--dubay-blue); text-align:right; font-size:.65rem; }
        .dubay-mix-bar-row > small { color:var(--dubay-muted); font-size:.58rem; text-align:right; white-space:nowrap; }
        .dubay-neutral-donut { display:block; width:5.25rem; height:5.25rem; flex:none; border:12px solid #e8ebef; border-radius:50%; }
        .dubay-composition-empty { border-top:1px solid #f1f2f4; padding-top:.7rem; }
        .dubay-operations-card { display:grid; grid-template-columns:1fr 1fr; align-content:start; }
        .dubay-operations-card h3 { grid-column:1/-1; margin-bottom:.8rem; }
        .dubay-operations-card > div { display:grid; gap:.3rem; padding:.3rem .7rem; border-left:1px solid var(--dubay-line); }
        .dubay-operations-card > div:first-of-type { border:0; padding-left:0; }
        .dubay-operations-card span { color:var(--dubay-muted); font-size:.68rem; }
        .dubay-operations-card strong { color:var(--dubay-blue); font-size:1.2rem; }
        .dubay-opportunities { border-left:3px solid #d8bf86; }
        .dubay-opportunities > span { color:#9c7e48; font-size:.58rem; letter-spacing:.12em; }
        .dubay-opportunities h3 { margin:.35rem 0; }
        .dubay-opportunities a { color:#9c7e48; font-size:.7rem; text-decoration:none; }
        .dubay-opportunities a:hover { text-decoration:underline; }
        .dubay-service-charts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem; margin:1rem 0 1.2rem; }
        .dubay-service-chart { min-width:0; padding:.85rem; border:1px solid var(--dubay-line); border-radius:.4rem; background:#fcfcfb; }
        .dubay-service-chart h3 { margin:0 0 .45rem; color:var(--dubay-muted); font-size:.78rem; font-weight:600; }
        .dubay-service-chart-canvas { position:relative; width:100%; min-height:10.5rem; }
        .dubay-service-chart-canvas canvas { width:100%!important; height:100%!important; }
        .dubay-kpi-tile strong { color: var(--dubay-blue); }
        .dubay-kpi-table thead { background: #edf1f6; color: var(--dubay-blue); }
        .dubay-kpi-table tbody tr { border-color: var(--dubay-line); }
        .dubay-strategic-filters select, .dubay-strategic-filters input { background: white; border-color: #cbd3de; color: var(--dubay-blue-dark); border-radius: .35rem; }
        .dubay-strategic-filters button { background: var(--dubay-gold); border-color: var(--dubay-gold); border-radius: .35rem; }
        .dubay-kpi-toggle { color: var(--dubay-blue); }
        .dubay-kpi-panel:has(input[value="table"]:checked) .dubay-kpi-bars,
        .dubay-kpi-panel:has(input[value="chart"]:checked) .dubay-kpi-scroll { display: none; }
        .dubay-kpi-bars { display: grid; gap: .7rem; }
        .dubay-kpi-bars li { display: grid; gap: .25rem; }
        .dubay-kpi-bars meter { width: 100%; height: .85rem; accent-color: var(--dubay-gold); }
        .dubay-kpi-bars meter::-webkit-meter-optimum-value { background: var(--dubay-gold); }
        .dubay-executive-hero { display:grid; grid-template-columns:minmax(0,1.3fr) minmax(16rem,.7fr); gap:1.5rem; align-items:center; padding:clamp(1.25rem,3vw,2.4rem); color:white; background:linear-gradient(120deg,var(--dubay-blue-dark),var(--dubay-blue)); border-radius:.55rem; }
        .dubay-executive-hero h2,.dubay-executive-hero p { color:white; }
        .dubay-executive-hero strong { display:block; font-size:clamp(2.4rem,6vw,4.6rem); font-variant-numeric:tabular-nums; color:var(--dubay-gold-light); line-height:1.1; }
        .dubay-executive-hero .unavailable { color:#ffffffb8; font-size:1.05rem; }
        .dubay-executive-hero .executive-label { color:var(--dubay-gold-light); font-size:.75rem; letter-spacing:.15em; text-transform:uppercase; }
        .dubay-executive-pulse { display:grid; gap:.7rem; grid-template-columns:repeat(4,minmax(0,1fr)); margin:1rem 0 1.6rem; padding:1rem 0; border-top:1px solid var(--dubay-line); border-bottom:1px solid var(--dubay-line); }
        .dubay-executive-pulse div { padding:0 .9rem; border-left:1px solid var(--dubay-line); }
        .dubay-executive-pulse div:first-child { border:0; padding-left:0; }
        .dubay-executive-pulse dt { color:var(--dubay-muted); font-size:.77rem; }
        .dubay-executive-pulse dd { margin-top:.2rem; color:var(--dubay-blue); font-size:1.2rem; font-weight:650; font-variant-numeric:tabular-nums; }
        .dubay-executive-section { margin-top:1.7rem; }
        .dubay-executive-heading { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:end; gap:.5rem; margin-bottom:.8rem; }
        .dubay-executive-heading h2 { font-family:var(--dubay-font-display); font-size:1.45rem; }
        .dubay-executive-heading p { color:var(--dubay-muted); font-size:.8rem; }
        .dubay-executive-unavailable { padding:1rem; background:#fff; border:1px solid var(--dubay-line); color:var(--dubay-muted); border-radius:.4rem; }
        .dubay-dashboard-tabs a { color:var(--dubay-blue) !important; }
        .dubay-presentation-actions { display:flex; justify-content:flex-end; gap:.5rem; margin:.8rem 0 0; }
        .dubay-presentation-actions button { padding:.55rem .8rem; border:1px solid var(--dubay-blue); border-radius:.35rem; color:var(--dubay-blue); background:white; font-size:.8rem; }
        body[data-meeting="true"] .dubay-sidebar, body[data-meeting="true"] [data-dashboard-tabs], body[data-meeting="true"] .dubay-strategic-filters { display:none !important; }
        body[data-meeting="true"] .dubay-shell { grid-template-columns:minmax(0,1fr); }
        body[data-meeting="true"] .dubay-content { grid-column:1 / -1; width:100%; max-width:100rem; margin-inline:auto; padding:2rem clamp(1rem,4vw,4rem); }
        body[data-meeting="true"] .dubay-presentation-actions { position:fixed; right:.65rem; bottom:.65rem; z-index:1000; margin:0; }
        body[data-meeting="true"] .dubay-presentation-actions button { min-height:0; padding:.22rem .48rem; color:white; background:var(--dubay-blue); border-color:var(--dubay-blue); border-radius:.25rem; box-shadow:0 1px 4px #061c3c20; font-size:.65rem; line-height:1.2; }
        body[data-meeting="true"] .dubay-executive-hero { min-height:34vh; }
        body[data-meeting="true"] .dubay-executive-pulse dd { font-size:clamp(1.5rem,3vw,2.4rem); }
        body[data-meeting="true"] .dubay-executive-section { break-inside:avoid; margin-top:3rem; }
        @media print { .dubay-sidebar,.dubay-presentation-actions,.dubay-dashboard-tabs,.dubay-strategic-filters { display:none !important; } body { background:white !important; } }
        .dubay-dashboard-tabs a[aria-selected="true"] { border-color:var(--dubay-gold) !important; }
        .dubay-content > header { min-height:62px; align-items:center!important; margin:0 -1.4rem 1.1rem; padding:.7rem 1.4rem!important; background:white!important; border:0!important; border-bottom:1px solid var(--dubay-line)!important; border-radius:0!important; }
        .dubay-content > header h1 { font-family:var(--dubay-font-display); font-size:1.45rem!important; line-height:1.2!important; }
        .dubay-content > header > div:first-child { flex:0 0 11rem; }
        .dubay-content > header > div:first-child > h1 { white-space:nowrap; }
        .dubay-content > header > div:last-of-type { flex:1 1 36rem; }
        .dubay-strategic-filters select,.dubay-strategic-filters input { font:inherit; font-size:.78rem; }
        .dubay-strategic-filters label { line-height:1.25; }
        .dubay-unit-list a { text-decoration:none; }
        .dubay-content > nav a { text-decoration:none; }
        .dubay-content [data-professional-service] th small { display:block; font-size:.68rem; }
        .dubay-content table { border-collapse:separate; border-spacing:0; }
        .dubay-kpi-table th,.dubay-kpi-table td { padding:.55rem .65rem; }
        .dubay-kpi-table tbody tr:nth-child(even) { background:#f7f8fa; }
        .dubay-content > header #dashboard-scope { display:none; }
        .dubay-content > header > div:last-of-type { max-width:100%!important; width:auto!important; }
        .dubay-strategic-filters { display:flex; flex-wrap:nowrap; align-items:end; gap:.5rem; }
        .dubay-strategic-filters label { flex:0 1 11rem; min-width:8rem; }
        .dubay-strategic-filters select,.dubay-strategic-filters input { width:100%; min-height:36px; padding:.35rem .55rem; font-size:.78rem; }
        .dubay-strategic-filters button { min-height:36px; padding:.4rem .8rem; white-space:nowrap; }
        .dubay-calendar-help { display:none; }
        .dubay-presentation-actions { position:absolute; top:5.5rem; right:1.5rem; z-index:5; margin:0; }
        .dubay-content > nav { margin-top:.5rem!important; }
        .dubay-kpi-strip { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.65rem; }
        .dubay-kpi-tile { min-height:82px; padding:.8rem .9rem; }
        .dubay-kpi-tile h2 { margin:0; font-size:.75rem; font-weight:500; color:var(--dubay-muted); }
        .dubay-kpi-tile strong { margin-top:.35rem; font-size:1.15rem; }
        .dubay-executive-hero { min-height:172px; padding:1.25rem 1.5rem; }
        .dubay-executive-hero strong { font-size:1.8rem; line-height:1.2; }
        .dubay-executive-hero .unavailable { display:inline-block; padding:.32rem .55rem; background:#ffffff12; border-radius:.25rem; font-size:.85rem; }
        .dubay-executive-pulse { margin:.6rem 0 1rem; padding:.65rem 0; }
        .dubay-executive-section { margin-top:1rem; }
        .dubay-executive-heading { margin-bottom:.55rem; }
        .dubay-executive-heading h2 { font-size:1.1rem; }
        .dubay-kpi-panel { padding:1rem; }
        .dubay-kpi-table { min-width:48rem; }
        .dubay-dashboard-tabs { border-color:var(--dubay-line)!important; }
        .dubay-presentation-actions button { min-height:34px; padding:.4rem .7rem; }

        @media (min-width: 64rem) {

        }
        @media (max-width: 63.99rem) {
            .dubay-shell { display:block; }
            .dubay-sidebar { position:relative; height:auto; display:flex; flex-wrap:wrap; gap:1rem; padding:.8rem 1rem; }
            .dubay-sidebar nav { margin:0; }
            .dubay-sidebar nav > p { display:none; }
            .dubay-unit-list { display:flex; flex-wrap:wrap; }
            .dubay-sidebar { display:grid; gap:.8rem; }
            .dubay-brand { border-bottom:0; }
            .dubay-executive-hero { grid-template-columns:1fr; }
            .dubay-executive-pulse { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .dubay-executive-pulse div:nth-child(3) { border-left:0; padding-left:0; }
            .dubay-content { padding:0 .8rem 1.5rem; }
            .dubay-content > header { margin:0 -.8rem .75rem; padding:.65rem .8rem!important; }
            .dubay-content > header > div:first-child { flex:1 1 100%; }
            .dubay-content > header > div:last-of-type { width:100%!important; flex-basis:100%; }
            .dubay-strategic-filters { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); }
            .dubay-strategic-filters label { min-width:0; }
            .dubay-presentation-actions { position:static; margin:.5rem 0; }
            .dubay-kpi-strip { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .dubay-executive-hero { min-height:0; }
        }
        @media (max-width: 47.99rem) {
            .dubay-service-charts { grid-template-columns:minmax(0,1fr); }
            .dubay-overview-title { align-items:start; flex-direction:column; }
            .dubay-overview-period-block { justify-items:start; width:100%; }
            .dubay-overview-date-filter { flex-wrap:wrap; }
            .dubay-overview-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .dubay-overview-kpis .dubay-overview-revenue { grid-column:1/-1; }
            .dubay-overview-grid { grid-template-columns:minmax(0,1fr); }
            .dubay-mix-visual { grid-template-columns:minmax(10rem,.9fr) minmax(0,1.1fr); gap:.8rem; }
            .dubay-mix-bar-row { grid-template-columns:minmax(0,1fr) auto; grid-template-areas:'label actual' 'bar meta'; gap:.35rem .55rem; }
            .dubay-mix-bar-row > button,.dubay-mix-bar-row > span { grid-area:label; min-width:0; overflow-wrap:anywhere; }
            .dubay-mix-bar-row > div { grid-area:bar; }
            .dubay-mix-bar-row > strong { grid-area:actual; }
            .dubay-mix-bar-row > small { grid-area:meta; min-width:0; max-width:100%; text-align:right; white-space:normal; line-height:1.25; }
            .dubay-mix-bar-row > small > span { white-space:normal; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#0b1420] font-sans text-[#f4f7fb] antialiased">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:bg-white focus:p-3 focus:text-black">
        Ir para o conteúdo
    </a>

    <div class="dubay-shell">
        <aside class="dubay-sidebar">
            <div class="dubay-brand">
                <p class="font-serif text-2xl tracking-[0.18em] text-[#edc88e]">DUBAY</p>
                <p class="text-xs tracking-widest text-[#abc0ce]">IMAGEM MASCULINA · GESTÃO</p>
            </div>
            <nav aria-label="Visão e unidades" class="mt-5">
                <p class="mb-2 text-xs font-semibold tracking-widest text-[#edc88e] uppercase">Visão e unidades</p>
                <ul class="dubay-unit-list">
                    @foreach (['' => 'Todas as unidades'] + $unitOptions as $id => $label)
                        <li>
                            <a href="{{ route('admin.dashboard', array_filter(['month' => $selectedMonth, 'unit_id' => $id, 'from' => $from ?? '', 'to' => $to ?? '', 'indicator_id' => $selectedRubric ?? '', 'date_from' => $professionalRankings['from'] ?? null, 'date_to' => $professionalRankings['to'] ?? null])) }}"
                                @if (($professionalRankings['unit'] ?? $selectedUnit ?? '') === $id && ! $unitError) aria-current="page" @endif>
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

    <main id="conteudo" tabindex="-1" class="dubay-content mx-auto min-w-0 max-w-[100rem] px-5 pt-8 pb-12 focus-visible:outline-[#edc88e] sm:px-8 sm:pt-12 lg:px-10">
        <header class="flex min-w-0 flex-wrap items-end justify-between gap-4 rounded-xl border border-[#344d5f] bg-[#162638] p-4 sm:p-5">
            <div class="min-w-0">
                @if ($simulated)
                    <p class="mb-3 inline-flex flex-wrap items-baseline gap-x-2 rounded-md border border-[#796950] bg-[#213244] px-2.5 py-1.5 text-sm text-[#c4d2dd]">
                        <strong class="text-[#edc88e]">Dados simulados</strong>
                        <span>Dados fictícios do mock oficial.</span>
                    </p>
                @endif
                <p class="mb-2 text-xs font-semibold tracking-[0.16em] text-[#edc88e] uppercase" id="dashboard-scope">{{ ! empty($professionalRankings) ? ($professionalRankings['units'][$professionalRankings['unit']] ?? 'Todas as unidades') : $scopeLabel }}</p>
                <h1 class="font-serif text-4xl leading-tight sm:text-5xl">{{ ! empty($professionalRankings) ? 'Visão estratégica' : 'Painel administrativo' }}</h1>
            </div>
            @if (! empty($professionalRankings))
                    <div class="w-full text-xs text-[#abc0ce]">
                        @if ($professionalRankings['latest'])
                            Última atualização do recorte em {{ $professionalRankings['latest']->format('d/m/Y H:i') }}
                            @if ($professionalRankings['latest']->lt(now()->subDay()))
                                · dados desatualizados
                            @endif
                        @endif
                        @if (auth()->check())
                            <span class="ml-3">{{ auth()->user()->name }}</span>
                        @endif
                    </div>
            @else
                @include('admin.dashboard-financial-filters')
            @endif
        </header>

        <div class="dubay-presentation-actions">
            <form action="{{ route('users') }}"><button>Usuários</button></form>
            <form method="post" action="{{ route('logout') }}">@csrf<button>Sair</button></form>
            <button type="button" data-meeting-toggle aria-pressed="false">Modo reunião</button>
            
        </div>
        <nav aria-label="Seções do painel" class="mt-6 min-w-0">
            <ul data-dashboard-tabs class="dubay-dashboard-tabs flex gap-1.5 overflow-x-auto overscroll-x-contain border-b border-[#30475b]">
                @php
                    $tabs = ! empty($professionalRankings)
                        ? ['visao-geral' => 'Visão geral', 'analise-financeira' => 'Financeiro', 'profissionais' => 'Profissionais', 'metas' => 'Metas', 'evolucao' => 'Histórico']
                        : ['visao-geral' => 'Visão geral', 'indicadores' => 'Indicadores', 'analise-financeira' => 'Financeiro', 'profissionais' => 'Profissionais', 'cumprimento-metas' => 'Metas', 'evolucao' => 'Evolução'];
                    if (isset($financialRubrics)) {
                        $tabs = empty($professionalRankings)
                            ? ['rubricas-financeiras' => 'Rubricas financeiras'] + $tabs
                            : $tabs + ['configuracao' => 'Configuração'];
                    }
                @endphp
                @foreach ($tabs as $id => $label)
                    <li class="shrink-0">
                        <a id="aba-{{ $id }}" href="#{{ $id }}"
                            class="block whitespace-nowrap border-b-[3px] border-transparent px-4 py-3 text-sm font-bold text-[#a5bdcc] hover:text-white focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[#edc88e] aria-selected:border-[#edc88e] aria-selected:text-white motion-safe:transition-colors">
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @foreach ($analyticsNotices ?? [] as $notice)
            <div class="mt-3">@include('admin.dashboard-state', $notice)</div>
        @endforeach

        @php
            $money = fn (?int $cents) => $cents === null ? 'Indisponível' : 'R$ '.number_format($cents / 100, 2, ',', '.');
            $percentage = fn ($value) => number_format($value, 2, ',', '.').'%';
            $dashboardCharts = [
                'history' => ['id' => 'faturamento-mensal', 'title' => 'Evolução do faturamento bruto', 'detail' => $month ? $scopeLabel.' · histórico até '.$month : $scopeLabel, 'type' => 'line', 'rows' => $analytics['timeline'] ?? []],
                'composition' => ['id' => 'composicao-receitas', 'title' => 'Composição das receitas', 'detail' => $scopeLabel.' · quatro motores de receita', 'type' => 'doughnut', 'rows' => $analytics['composition']['items'] ?? []],
                'comparison' => ['id' => 'faturamento-unidades', 'title' => 'Comparativo geral entre unidades', 'detail' => $month ? 'Grupo · faturamento bruto na competência '.$month : 'Grupo · faturamento bruto', 'type' => 'bar', 'rows' => $analytics['comparison'] ?? []],
            ];
        @endphp

        @if (isset($financialRubrics) && empty($professionalRankings))
            @include('admin.dashboard-financial-rubrics')
        @endif

        @include('admin.dashboard-overview')

        @include('admin.dashboard-analytics')

        <section id="evolucao" aria-labelledby="titulo-evolucao" class="mt-6 min-w-0 space-y-4 scroll-mt-5">
            @isset($analytics)
                @include('admin.dashboard-chart', ['chart' => $dashboardCharts['history']])
            @endisset
            @include('admin.dashboard-trends', ['panelId' => 'titulo-evolucao', 'summary' => false])
        </section>
        @if (isset($goalEditor))
            @include('admin.dashboard-goals')
        @endif
        @if (isset($financialRubrics) && ! empty($professionalRankings))
            <section id="configuracao" aria-label="Configuração" class="mt-6 min-w-0 scroll-mt-5">
                @include('admin.dashboard-workdays')
                @include('admin.dashboard-financial-filters')
                @include('admin.dashboard-financial-rubrics')
                @if (\Illuminate\Support\Facades\Route::has('admin.diagnostico-financeiro'))
                    <p class="mt-4"><a class="text-[#edc88e] underline" href="{{ route('admin.diagnostico-financeiro') }}">Diagnóstico financeiro</a></p>
                @endif
            </section>
        @endif
    </main>
    </div>
</body>
</html>
