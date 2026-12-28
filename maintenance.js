(() => {
    const blocks = document.querySelectorAll('.drp-maint[data-feed]');
    if (!blocks.length) return;
    function showRefresh(block) {
        const label = block.querySelector('.dm-meta span');
        if (label) label.hidden = false;
    }
    blocks.forEach(showRefresh);
    let busy = false;
    async function refresh() {
        if (document.hidden || busy) return;
        busy = true;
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
            const error = document.createElement('p');
            error.className = 'dm-error';
            error.setAttribute('role', 'status');
            error.textContent = blocks[0].dataset.error;
            html = error.outerHTML;
        } finally {
            busy = false;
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
    const seconds = Number(blocks[0].dataset.interval);
    if (!seconds || seconds < 30) return;
    setInterval(refresh, seconds * 1000);
    document.addEventListener('visibilitychange', refresh);
})();
