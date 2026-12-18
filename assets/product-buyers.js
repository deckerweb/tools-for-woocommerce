/* Native product search and purchase aggregation. Contact data is inserted as text only. */
(() => {
    'use strict';
    const root = document.getElementById('tfwc-buyers'), form = document.getElementById('tfwc-purchase-filters');
    if (!root || !form) return;
    const cfg = tfwcBuyers, t = (en, de) => cfg.de ? de : en;
    const node = (tag, text, parent) => { const e = document.createElement(tag); e.textContent = text; if (parent) parent.append(e); return e; };
    const query = document.getElementById('tfwc-product-query'), choices = document.getElementById('tfwc-product-results');
    let timer, searchSequence = 0, page = 1, sequence = 0;
    if (query) query.addEventListener('input', () => {
        clearTimeout(timer); const current = ++searchSequence, term = query.value.trim(); choices.replaceChildren();
        if (term.length < 2) return;
        timer = setTimeout(async () => {
            choices.textContent = t('Searching…', 'Suche läuft …');
            try {
                const result = await wp.apiFetch({path: '/tools-for-woocommerce/v1/buyer-products?search=' + encodeURIComponent(term)});
                if (current !== searchSequence) return;
                choices.replaceChildren();
                result.items.forEach(item => {
                    const b = node('button', item.label, choices); b.type = 'button'; b.className = 'button';
                    b.onclick = () => { form.elements.product.value = item.id; document.getElementById('tfwc-selected-product').textContent = item.label; choices.replaceChildren(); query.value = ''; form.querySelector('[type=submit],button.button-primary').focus(); };
                });
                if (!result.items.length) choices.textContent = t('No products found.', 'Keine Produkte gefunden.');
            } catch (error) { if (current === searchSequence) choices.textContent = error.message; }
        }, 300);
    });
    async function load() {
        if (!Number(form.elements.product.value) && !Number(form.elements.customer.value)) return;
        const current = ++sequence;
        root.replaceChildren(node('p', t('Loading…', 'Wird geladen …')));
        try {
            const params = new URLSearchParams(new FormData(form)); params.delete('page'); params.delete('view'); params.set('page', page);
            const data = await wp.apiFetch({path: cfg.path + '?' + params});
            if (current !== sequence) return;
            root.replaceChildren(); node('h3', data.title, root);
            const wrap = node('div', '', root); wrap.className = 'tfwc-tools-table';
            const table = node('table', '', wrap); table.className = 'widefat striped';
            const head = node('tr', '', node('thead', '', table));
            [data.by_customer ? t('Product / variant', 'Produkt / Variante') : t('Customer', 'Kunde'), t('Units after quantity refunds', 'Stück nach Mengenerstattungen'), t('Orders', 'Bestellungen'), t('Last order', 'Letzte Bestellung'), t('Order links', 'Bestelllinks')].forEach(label => node('th', label, head).scope = 'col');
            const body = node('tbody', '', table);
            data.items.forEach(item => {
                const tr = node('tr', '', body), name = node('td', '', tr);
                if (!data.by_customer && item.customer) node('a', item.name, name).href = item.customer;
                else name.textContent = item.name;
                if (!data.by_customer) node('div', item.kind, name);
                node('td', String(item.quantity), tr); node('td', String(item.count), tr);
                node('td', item.last ? new Date(item.last).toLocaleDateString(document.documentElement.lang || undefined) : '—', tr);
                const links = node('td', '', tr);
                Object.values(item.links).forEach(item => { const a = node('a', item.label, links); a.href = item.url; links.append(document.createTextNode(' ')); });
            });
            if (!data.items.length) node('p', t('No matching purchases.', 'Keine passenden Käufe.'), root);
            const nav = node('nav', '', root); nav.className = 'tfwc-tools-actions';
            const prev = node('button', t('Previous', 'Zurück'), nav), next = node('button', t('Next', 'Weiter'), nav);
            [prev, next].forEach(b => { b.type = 'button'; b.className = 'button'; });
            prev.disabled = page <= 1; next.disabled = page >= data.pages;
            prev.onclick = () => { page--; load(); }; next.onclick = () => { page++; load(); };
            node('span', page + ' / ' + Math.max(1, data.pages) + ' · ' + data.total, nav);
        } catch (error) { if (current === sequence) root.replaceChildren(node('p', error.message)); }
    }
    load();
})();
