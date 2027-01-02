(() => {
    const blocks = document.querySelectorAll('.drp-maint[data-feed]');
    if (!blocks.length) return;
    function tools(container) {
        container.querySelectorAll('[data-dm-event], [data-dm-calendar]').forEach(link => {
            const url = new URL(location.href);
            url.hash = '';
            url.search = '';
            for (const key of ['page_id', 'p', 'lang']) {
                const value = new URL(location.href).searchParams.get(key);
                if (value) url.searchParams.set(key, value);
            }
            if (link.dataset.dmCalendar) url.searchParams.set('maintenance_calendar', link.dataset.dmCalendar);
            else if (link.dataset.dmEvent !== '0') url.searchParams.set('maintenance_event', link.dataset.dmEvent);
            link.href = url.href;
        });
        container.querySelectorAll('.dm-tools button').forEach(button => { button.hidden = false; });
        countdown(container);
    }
    function countdown(container) {
        const now = Date.now();
        container.querySelectorAll('[data-dm-start]').forEach(clock => {
            const {start, stop} = clock.parentElement.dataset;
            const before = now < Date.parse(start);
            const left = Math.ceil((Date.parse(before ? start : stop) - now) / 1000);
            clock.textContent = left <= 0 ? '' : (before ? clock.dataset.dmStart : clock.dataset.dmEnd) +
                ' ' + Math.floor(left/3600) + 'h ' + Math.floor(left%3600/60) + 'm ' + left%60 + 's';
        });
    }
    function downloadCalendar(panel, link) {
        const utc = value => new Date(value).toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z');
        const title = panel.closest('article').querySelector('h3').textContent
            .replace(/\\/g, '\\\\').replace(/\r?\n|\r/g, '\\n').replace(/[;,]/g, '\\$&');
        const fold = line => {
            const encoder = new TextEncoder();
            let out = '', length = 0;
            for (const char of line) {
                const bytes = encoder.encode(char).length;
                if (length + bytes > 75) { out += '\r\n '; length = 1; }
                out += char;
                length += bytes;
            }
            return out;
        };
        const body = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Maintenance Status for LibreNMS//EN',
            'BEGIN:VEVENT', 'UID:maintenance-' + link.dataset.dmEvent + '@' + location.hostname,
            'DTSTAMP:' + utc(Date.now()), 'DTSTART:' + utc(panel.dataset.start), 'DTEND:' + utc(panel.dataset.stop),
            'SUMMARY:' + title, 'URL:' + link.href, 'END:VEVENT', 'END:VCALENDAR', ''].map(fold).join('\r\n');
        const download = document.createElement('a');
        download.href = URL.createObjectURL(new Blob([body], {type:'text/calendar;charset=utf-8'}));
        download.download = 'maintenance-' + link.dataset.dmEvent + '.ics';
        download.click();
        setTimeout(() => URL.revokeObjectURL(download.href), 1000);
    }
    blocks.forEach(block => {
        tools(block);
        block.addEventListener('click', async event => {
            const button = event.target.closest('.dm-tools button');
            if (!button) return;
            const panel = button.closest('.dm-tools');
            const link = panel.querySelector('a');
            if (button.hasAttribute('data-dm-ics')) return downloadCalendar(panel, link);
            try {
                await navigator.clipboard.writeText(link.href);
                button.textContent = button.dataset.dmCopy;
            } catch { window.prompt(button.textContent, link.href); }
        });
    });
    setInterval(() => blocks.forEach(countdown), 1000);
    function showRefresh(block) {
        const label = block.querySelector('.dm-meta span');
        if (label) label.hidden = false;
    }
    blocks.forEach(showRefresh);
    const feeds = new Map();
    blocks.forEach(block => {
        const url = block.dataset.feed;
        if (!feeds.has(url)) feeds.set(url, []);
        feeds.get(url).push(block);
    });
    const busy = new Set();
    async function refreshFeed(blocks, url) {
        if (document.hidden || busy.has(url)) return;
        busy.add(url);
        let html;
        try {
            const response = await fetch(url, {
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
            busy.delete(url);
        }
        blocks.forEach(block => {
            const next = document.createElement('div');
            next.innerHTML = html;
            showRefresh(next);
            tools(next);
            const expanded = new Set([...block.querySelectorAll('details[open]')].map(el => el.dataset.notice));
            next.querySelectorAll('details').forEach(el => { el.open = expanded.has(el.dataset.notice); });
            if (block.innerHTML === next.innerHTML) return;
            const focused = block.querySelector('summary:focus')?.parentElement.dataset.notice;
            block.replaceChildren(...next.childNodes);
            if (focused) block.querySelector('details[data-notice="' + focused + '"] summary')?.focus({preventScroll:true});
        });
    }
    const refresh = () => feeds.forEach(refreshFeed);
    const seconds = Number(blocks[0].dataset.interval);
    if (!seconds || seconds < 30) return;
    setInterval(refresh, seconds * 1000);
    document.addEventListener('visibilitychange', refresh);
})();
