(() => {
    const blocks = document.querySelectorAll('.drp-maint[data-feed]');
    if (!blocks.length) return;
    function showRefresh(block) {
        const label = block.querySelector('.dm-meta span');
        if (label) label.hidden = false;
    }
    blocks.forEach(showRefresh);
    async function refresh() {
        if (document.hidden) return;
        let html;
        try {
            const response = await fetch(blocks[0].dataset.feed, {
                credentials: 'omit', cache: 'no-store', signal: AbortSignal.timeout(12000)
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (typeof data.html !== 'string') throw new Error();
            html = data.html;
        } catch {
            html = '<p class="dm-error" role="status">Maintenance status is temporarily unavailable. Please check back shortly.</p>';
        }
        blocks.forEach(block => {
            const next = document.createElement('div');
            next.innerHTML = html;
            showRefresh(next);
            const expanded = new Set([...block.querySelectorAll('details[open]')].map(el => el.dataset.notice));
            next.querySelectorAll('details').forEach(el => { el.open = expanded.has(el.dataset.notice); });
            if (block.innerHTML === next.innerHTML) return;
            const focused = block.querySelector('summary:focus')?.parentElement.dataset.notice;
            block.replaceChildren(...next.childNodes);
            if (focused) block.querySelector('details[data-notice="' + focused + '"] summary')?.focus({preventScroll:true});
        });
    }
    setInterval(refresh, 60000);
    document.addEventListener('visibilitychange', refresh);
})();
