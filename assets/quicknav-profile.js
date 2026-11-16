(() => {
    const panel = document.getElementById('tfwc-favorites');
    if (!panel) return;

    const details = panel.querySelector('details');
    const search = panel.querySelector('input[type="search"]');
    const summary = panel.querySelector('[data-tfwc-selected]');
    const choices = Array.from(panel.querySelectorAll('[data-tfwc-choice]'), (row) => ({
        row,
        input: row.querySelector('input'),
        label: row.textContent.trim(),
    }));

    search.addEventListener('input', () => {
        const terms = search.value.trim().toLocaleLowerCase().split(/\s+/);
        choices.forEach(({ row, label }) => {
            row.hidden = !terms.every((term) => label.toLocaleLowerCase().includes(term));
        });
    });

    details.addEventListener('change', ({ target }) => {
        if (target.type !== 'checkbox') return;
        summary.replaceChildren(...choices.filter(({ input }) => input.checked).map(({ label }) => {
            const item = document.createElement('li');
            item.textContent = label;
            return item;
        }));
    });
})();
