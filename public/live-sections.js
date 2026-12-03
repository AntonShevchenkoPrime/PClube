(() => {
    const sections = Array.from(document.querySelectorAll('[data-live-section][id]'));
    if (!sections.length) return;

    let refreshing = false;
    let submitting = false;
    document.addEventListener('submit', (event) => {
        if (event.target.method !== 'dialog') submitting = true;
    });

    const refresh = async () => {
        if (refreshing || submitting || document.hidden) return;
        refreshing = true;
        try {
            const urls = new Set(sections.map((section) => section.dataset.liveUrl || location.href));
            for (const url of urls) {
                if (new URL(url, location.href).origin !== location.origin) continue;
                const response = await fetch(url, { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-PClube-Live': '1' } });
                if (!response.ok || response.redirected || submitting) continue;
                const source = new DOMParser().parseFromString(await response.text(), 'text/html');
                for (const section of sections) {
                    if ((section.dataset.liveUrl || location.href) !== url) continue;
                    const active = document.activeElement;
                    if ((section.contains(active) && active.matches('a,button,input,textarea,select,[contenteditable="true"]'))
                        || section.querySelector('dialog[open]')) continue;
                    const next = source.getElementById(section.id);
                    if (next && section.innerHTML !== next.innerHTML) {
                        const scrollers = Array.from(section.querySelectorAll('.club-table-wrap'));
                        section.replaceChildren(...next.childNodes);
                        section.querySelectorAll('.club-table-wrap').forEach((scroll, index) => {
                            if (scrollers[index]) scroll.scrollLeft = scrollers[index].scrollLeft;
                        });
                    }
                }
            }
        } catch {
            // Keep the last displayed data until the connection returns.
        } finally {
            refreshing = false;
        }
    };

    window.addEventListener('pageshow', (event) => {
        submitting = false;
        if (event.persisted) refresh();
    });
    document.addEventListener('visibilitychange', refresh);
    window.setInterval(refresh, 8000);
})();
