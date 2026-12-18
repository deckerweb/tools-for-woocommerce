(() => {
    'use strict';
    document.querySelectorAll('.tfwc-guided-preview').forEach(section => {
        const button = section.querySelector('[data-tfwc-preview]'), result = section.querySelector('.tfwc-guided-result');
        let sequence = 0;
        button.addEventListener('click', async () => {
            const current = ++sequence, settings = {}, form = section.closest('form');
            form.querySelectorAll('[name^="ddw_twc_settings["]').forEach(input => {
                const key = input.name.match(/^ddw_twc_settings\[([a-z_]+)\]$/)?.[1];
                if (key) settings[key] = input.type === 'checkbox' ? input.checked : input.value;
            });
            const items = [...section.querySelectorAll('.tfwc-sample-item')].map(row => Object.fromEntries([...row.querySelectorAll('[data-sample]')].map(input => [input.dataset.sample, input.value])));
            result.textContent = tfwcGuided.loading;
            try {
                const data = await wp.apiFetch({path: tfwcGuided.path, method: 'POST', data: {kind: section.dataset.kind, settings, items}});
                if (current !== sequence) return;
                const list = document.createElement('ul'); data.lines.forEach(text => { const li = document.createElement('li'); li.textContent = text; list.append(li); }); result.replaceChildren(list);
            } catch (error) { if (current === sequence) result.textContent = error.message; }
        });
    });
})();
