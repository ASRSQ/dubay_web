function scrollBehavior() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
}

export function setupDashboardTabs(onActivate) {
    const list = document.querySelector('[data-dashboard-tabs]');
    const tabs = [...list.querySelectorAll('a[href^="#"]')].filter((tab) => {
        const available = Boolean(document.getElementById(tab.hash.slice(1)));
        tab.parentElement.hidden = !available;
        return available;
    });
    const panels = tabs.map((tab) => document.getElementById(tab.hash.slice(1)));
    const form = document.querySelector('[data-dashboard-filters]');
    const clear = form?.querySelector('[data-clear-filters]');
    let activeTab;
    let frame;

    list.setAttribute('role', 'tablist');
    list.setAttribute('aria-label', 'Seções do painel');
    tabs.forEach((tab, index) => {
        tab.parentElement.setAttribute('role', 'none');
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panels[index].id);
        panels[index].setAttribute('role', 'tabpanel');
        panels[index].setAttribute('aria-labelledby', tab.id);
        panels[index].tabIndex = 0;
    });

    function reveal(tab, behavior = 'instant') {
        const item = tab.getBoundingClientRect();
        const area = list.getBoundingClientRect();
        const delta = item.left < area.left ? item.left - area.left : Math.max(0, item.right - area.right);
        if (delta) list.scrollBy({ left: delta, behavior });
    }

    function moveTabStop(tab) {
        tabs.forEach((candidate) => { candidate.tabIndex = candidate === tab ? 0 : -1; });
    }

    function activate(tab, updateUrl = false) {
        activeTab = tab;
        const activeIndex = tabs.indexOf(tab);
        tabs.forEach((candidate, index) => {
            candidate.setAttribute('aria-selected', String(candidate === tab));
            panels[index].hidden = index !== activeIndex;
        });
        moveTabStop(tab);
        if (updateUrl) history.replaceState(history.state, '', tab.hash);

        if (form && clear) {
            const applyUrl = new URL(form.action);
            const clearUrl = new URL(clear.href);
            applyUrl.hash = clearUrl.hash = tab.hash;
            form.action = applyUrl.href;
            clear.href = clearUrl.href;
        }

        reveal(tab, updateUrl ? scrollBehavior() : 'instant');
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => onActivate(panels[activeIndex]));
    }

    function syncFromUrl() {
        activate(tabs.find((tab) => tab.hash === location.hash) ?? tabs[0]);
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[role="tab"], [data-dashboard-tab-link]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const tab = tabs.find((candidate) => candidate.hash === link.hash);
        if (!tab) return;
        event.preventDefault();
        activate(tab, true);
        if (link !== tab) {
            tab.focus({ preventScroll: true });
            list.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: scrollBehavior() });
        }
    });

    list.addEventListener('keydown', (event) => {
        const index = tabs.indexOf(event.target);
        if (index < 0) return;
        const next = {
            ArrowLeft: tabs[(index - 1 + tabs.length) % tabs.length],
            ArrowRight: tabs[(index + 1) % tabs.length],
            Home: tabs[0],
            End: tabs.at(-1),
        }[event.key];

        if (next) {
            event.preventDefault();
            moveTabStop(next);
            next.focus({ preventScroll: true });
            reveal(next);
        } else if (event.key === ' ' || event.key === 'Enter') {
            event.preventDefault();
            activate(tabs[index], true);
        }
    });

    list.addEventListener('focusout', (event) => {
        if (!list.contains(event.relatedTarget)) moveTabStop(activeTab);
    });
    window.addEventListener('hashchange', syncFromUrl);
    new ResizeObserver(() => reveal(activeTab)).observe(list);
    syncFromUrl();
}

export function setupIndicatorCarousel(carousel) {
    const track = carousel.querySelector('[data-kpi-track]');
    const controls = carousel.querySelector('[data-kpi-controls]');
    const previous = controls.querySelector('[data-kpi-previous]');
    const next = controls.querySelector('[data-kpi-next]');

    function update() {
        const end = track.scrollWidth - track.clientWidth;
        controls.hidden = end <= 1;
        previous.disabled = track.scrollLeft <= 1;
        next.disabled = track.scrollLeft >= end - 1;
    }

    function step(direction) {
        const [first, second] = track.children;
        if (!second) return;
        const stride = second.getBoundingClientRect().left - first.getBoundingClientRect().left;
        if (stride <= 0) return;
        track.scrollBy({ left: direction * stride, behavior: scrollBehavior() });
    }

    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    track.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(update).observe(track);
    update();
}
