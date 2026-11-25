/* Site-wide shop navigation preferences; preview never changes live menus. */
(() => {
    'use strict';
    const form = document.getElementById('tfwc-shop-menus-form');
    if (!form || typeof tfwcShopMenus === 'undefined') return;
    const labels = tfwcShopMenus, body = form.querySelector('tbody'), split = document.getElementById('tfwc-menu-split'), preview = document.getElementById('tfwc-menu-preview');
    let dragging = null;
    const rows = () => [...body.rows];
    const render = () => {
        preview.replaceChildren();
        const parents = [...new Map(rows().map(row=>[row.dataset.parent,{label:row.dataset.parentLabel,order:Number(row.dataset.parentOrder)}])).entries()].sort((a,b)=>a[1].order-b[1].order);
        const areas = split.checked ? ['shop','management','hidden'] : [...parents.map(([key])=>key),'hidden'];
        const lists = {};
        areas.forEach(area => { const section = document.createElement('section'), title = document.createElement('h3'), list = document.createElement('ul'); title.textContent = labels[area] || parents.find(([key])=>key===area)?.[1].label || labels.native; section.append(title,list); preview.append(section); lists[area] = list; });
        rows().forEach((row,index) => {
            const select = row.querySelector('select'), area = select.value;
            row.querySelector('[data-home-field]').value = row.dataset.home;
            const item = document.createElement('li'); item.textContent = row.dataset.label;
            if (area === 'grouped') { item.textContent += ' · ' + labels.grouped; item.className = 'tfwc-grouped-preview'; }
            (lists[area] || lists[split.checked ? (area === 'grouped' ? 'shop' : row.dataset.home) : row.dataset.parent] || lists.shop).append(item);
            row.querySelector('[data-move=up]').disabled = index === 0;
            row.querySelector('[data-move=down]').disabled = index === body.rows.length - 1;
        });
    };
    body.addEventListener('click', event => {
        const button = event.target.closest('[data-move]'); if (!button) return;
        const row = button.closest('tr'), previous = row.previousElementSibling, next = row.nextElementSibling;
        if (button.dataset.move === 'up' && previous) body.insertBefore(row, previous);
        if (button.dataset.move === 'down' && next) body.insertBefore(next, row);
        render(); const focus = button.disabled ? row.querySelector('[data-move=' + (button.dataset.move === 'up' ? 'down' : 'up') + ']') : button; focus?.focus(); document.getElementById('tfwc-menu-order-status').textContent = labels.moved;
    });
    body.addEventListener('change', event => {
        const row = event.target.closest('tr');
        if (split.checked && event.target.value !== 'hidden') row.dataset.home = event.target.value;
        render();
    });
    split.addEventListener('change', () => {
        rows().forEach(row => {
            const select = row.querySelector('select'), hidden = select.value === 'hidden';
            if (select.value !== 'show' && select.value !== 'hidden') row.dataset.home = select.value;
            const choices = split.checked ? ['shop','management',...(row.dataset.default === 'grouped' ? ['grouped'] : []),'hidden'] : ['show','hidden'];
            select.replaceChildren();
            choices.filter(key => !(row.dataset.protected === '1' && key === 'hidden')).forEach(key => { const option = document.createElement('option'); option.value = key; option.textContent = labels[key]; select.append(option); });
            select.value = hidden ? 'hidden' : (split.checked ? row.dataset.home : 'show');
        }); render();
    });
    body.addEventListener('dragstart', event => { if(event.target.closest('input,select,button')) { event.preventDefault(); return; } dragging = event.target.closest('tr'); if (dragging) { event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', dragging.dataset.entry); } });
    body.addEventListener('dragover', event => { if(dragging) event.preventDefault(); });
    body.addEventListener('drop', event => { if(!dragging) return; const row=event.target.closest('tr'); if(row && row!==dragging) { event.preventDefault(); const rect = row.getBoundingClientRect(); body.insertBefore(dragging,event.clientY > rect.top + rect.height / 2 ? row.nextSibling : row); render(); } dragging=null; });
    body.addEventListener('dragend', () => {dragging=null;});
    form.addEventListener('submit', event => { if (event.submitter?.value === 'reset' && !window.confirm(labels.reset)) event.preventDefault(); });
    render();
})();
