(() => {
    const test = document.getElementById('drp-maint-test');
    if (!test) return;
    const input = document.getElementById('drp-maint-url');
    const output = document.getElementById('drp-maint-result');
    input.addEventListener('input', () => { output.textContent = ''; });
    test.addEventListener('click', async () => {
        const url = input.value.trim();
        test.disabled = true;
        output.classList.remove('dm-failed');
        output.textContent = test.dataset.busy;
        try {
            const body = new URLSearchParams({action: 'drp_maint_check', _ajax_nonce: test.dataset.nonce, url});
            const res = await fetch(window.ajaxurl, {method: 'POST', body});
            const data = await res.json();
            if (!res.ok || typeof data.data !== 'string') throw new Error();
            if (url !== input.value.trim()) return;
            output.textContent = data.data;
            output.classList.toggle('dm-failed', !data.success);
        } catch {
            output.textContent = test.dataset.error;
            output.classList.add('dm-failed');
        } finally {
            test.disabled = false;
        }
    });
})();
