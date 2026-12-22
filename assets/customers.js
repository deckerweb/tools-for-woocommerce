/* Local customer workspace. All customer strings are inserted as text, never HTML. */
(() => {
    'use strict';
    const root = document.getElementById('tfwc-customers');
    if (!root || typeof tfwcCustomers === 'undefined') return;
    const cfg = tfwcCustomers, t = key => cfg.strings[key] || key;
    const list = document.getElementById('tfwc-customer-list'), panel = document.getElementById('tfwc-customer-detail');
    const message = document.getElementById('tfwc-customer-message'), search = document.getElementById('tfwc-customer-search');
    const pager = document.getElementById('tfwc-customer-pagination');
    let page = 1, selected = null, detailPage = 1, listSequence = 0, detailSequence = 0, opener = null;
    const columns = ['Name', 'Type', 'Email', 'City', 'Orders', 'Last order'];
    const preferenceKey = 'tfwc-customer-columns-' + cfg.user;
    let preferred = columns;
    try { const saved = JSON.parse(localStorage.getItem(preferenceKey)); if (Array.isArray(saved)) preferred = ['Name', ...saved.filter(x => columns.includes(x))]; } catch (_) {}
    const enabled = new Set(preferred);
    const sortKeys = {'Name':'name','Type':'kind','Email':'email','City':'city','Orders':'orders','Last order':'last_order'};
    const discardEdits = () => !panel.querySelector('form[data-dirty="true"]') || window.confirm(t('Discard unsaved address changes?'));
    const node = (tag, text, cls) => { const el = document.createElement(tag); if (text !== undefined) el.textContent = text; if (cls) el.className = cls; return el; };
    const button = (label, action) => { const el = node('button', t(label), 'button'); el.type = 'button'; el.addEventListener('click', action); return el; };
    const link = (text, url) => { const el = node('a', text); el.href = url; return el; };
    const api = async (suffix = '', data = null) => {
        const url = new URL(cfg.url), [path, query = ''] = suffix.split('?');
        if (url.searchParams.has('rest_route')) url.searchParams.set('rest_route', url.searchParams.get('rest_route') + path);
        else url.pathname += path;
        new URLSearchParams(query).forEach((value, key) => url.searchParams.set(key, value));
        const response = await fetch(url.href, {credentials: 'same-origin', cache: 'no-store', headers: {'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/json'}, method: data ? 'POST' : 'GET', body: data ? JSON.stringify(data) : undefined});
        const result = await response.json();
        if (!response.ok) { const error = new Error(result.message || t('The request failed. Please try again.')); error.field = result.data?.field; throw error; }
        return result;
    };
    let exportButton;
    if(cfg.export_url){exportButton=button('Export customers',()=>{const url=new URL(cfg.export_url);new URLSearchParams(new FormData(search)).forEach((value,key)=>url.searchParams.set(key==='kind'?'customer_kind':key,value));location.href=url.href;});search.append(exportButton);}

    const fail = error => { message.textContent = error.message || t('The request failed. Please try again.'); };
    const detailLink = id => { const url = new URL(location.href); url.searchParams.set('customer', id); return url.href; };
    const close = () => { if (!discardEdits()) return; detailSequence++; panel.hidden = true; panel.replaceChildren(); selected = null; const url = new URL(location.href); url.searchParams.delete('customer'); history.replaceState(null, '', url); if (opener?.isConnected) opener.focus(); };
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) close(); });
    const renderList = items => {
        list.replaceChildren();
        if (!items.length) { list.append(node('p', t('No customers found.'))); return; }
        const table = node('table', undefined, 'widefat striped'), head = node('thead'), tr = node('tr'), body = node('tbody');
        columns.forEach(key => {
            const th = node('th'), sort = sortKeys[key], active = search.elements.sort.value === sort;
            th.scope = 'col'; th.dataset.column = key; th.hidden = !enabled.has(key);
            if (active) th.setAttribute('aria-sort', search.elements.direction.value === 'asc' ? 'ascending' : 'descending');
            const control = button(key, () => { search.elements.direction.value = active && search.elements.direction.value === 'asc' ? 'desc' : 'asc'; search.elements.sort.value = sort; page = 1; load(); });
            control.className = 'tfwc-customer-sort'; control.title = t(active && search.elements.direction.value === 'asc' ? 'Sort descending' : 'Sort ascending');
            const arrow = node('span', active ? (search.elements.direction.value === 'asc' ? ' ↑' : ' ↓') : ' ↕'); arrow.setAttribute('aria-hidden','true'); control.append(arrow); th.append(control); tr.append(th);
        });
        head.append(tr); table.append(head, body);
        items.forEach(item => {
            const row = node('tr'); row.dataset.customerId = item.id; if (Number(selected) === item.id) row.classList.add('is-selected');
            const open = node('a', item.name || item.email || '—'); open.href = detailLink(item.id); open.addEventListener('click', event => { if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return; event.preventDefault(); opener = open; detailPage = 1; show(item.id); });
            const values = [open, node('span', t(item.kind === 'account' ? 'Customer account' : 'Guest'), 'tfwc-customer-badge is-' + item.kind), item.email ? link(item.email, 'mailto:' + item.email) : '—', item.city || '—', String(item.count), item.last ? link(item.last.date, item.last.url) : '—'];
            columns.forEach((key, index) => { const td = node('td'); td.dataset.column = key; td.hidden = !enabled.has(key); if (values[index] instanceof Node) td.append(values[index]); else td.textContent = values[index]; row.append(td); });
            body.append(row);
        });
        list.append(table);
    };
    const buyerForm = document.getElementById('tfwc-customer-product-filter');
    const productQuery = document.getElementById('tfwc-inline-product-query');
    const choices = document.getElementById('tfwc-inline-product-results');
    const selection = document.getElementById('tfwc-inline-product-selection');
    let productId = 0, productLabel = '', buyerMode = false, lookupSequence = 0, lookupTimer;
    const quantityOption = node('option', t('Purchased units')); quantityOption.value = 'quantity'; quantityOption.disabled = true; quantityOption.hidden = true; search.elements.sort.append(quantityOption);
    const switchMode = active => {
        if (active && !buyerMode) { search.elements.sort.value = 'quantity'; search.elements.direction.value = 'desc'; }
        if (!active && buyerMode) { search.elements.sort.value = 'name'; search.elements.direction.value = 'asc'; }
        buyerMode = active; quantityOption.disabled = !active; quantityOption.hidden = !active;
        columnSettings.hidden = active; if (exportButton) exportButton.hidden = active;
    };
    const startBuyers = () => {
        if (!discardEdits()) return;
        if (!productId && !Number(buyerForm.elements.category.value)) { message.textContent = t('Select a product or category first.'); return; }
        detailSequence++; panel.hidden = true; panel.replaceChildren(); selected = null;
        const url = new URL(location.href); url.searchParams.delete('customer'); history.replaceState(null, '', url);
        switchMode(true); page = 1; load();
    };
    const renderBuyers = items => {
        list.replaceChildren(); if (!items.length) { list.append(node('p', t('No customers found.'))); return; }
        const table = node('table', undefined, 'widefat striped'), head = node('thead'), header = node('tr'), body = node('tbody');
        const labels = [['Name','name'],['Type','kind'],['Email','email'],['City','city'],['Purchased units','quantity'],['Matching orders','orders'],['Last matching order','last_order']];
        labels.forEach(([label,key]) => { const th=node('th');th.scope='col';const active=search.elements.sort.value===key;const control=button(label,()=>{search.elements.direction.value=active&&search.elements.direction.value==='desc'?'asc':'desc';search.elements.sort.value=key;page=1;load();});control.className='tfwc-customer-sort';const arrow=node('span',active?(search.elements.direction.value==='desc'?' ↓':' ↑'):' ↕');arrow.setAttribute('aria-hidden','true');control.append(arrow);th.append(control);if(active)th.setAttribute('aria-sort',search.elements.direction.value==='desc'?'descending':'ascending');header.append(th);});head.append(header);table.append(head,body);
        const numbers=new Intl.NumberFormat(document.documentElement.lang||undefined);
        items.forEach(item=>{const row=node('tr');row.dataset.customerId=item.customer_id;
            let name=node('span',item.name||item.email||'—');name.title=t('No customer index entry. Open a matching order for details.');
            if(item.customer_id){name=link(item.name||item.email||'—',detailLink(item.customer_id));name.addEventListener('click',event=>{if(event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;event.preventDefault();opener=name;detailPage=1;show(item.customer_id);});}
            const orderDetails=node('details');orderDetails.append(node('summary',String(item.count)));Object.values(item.links||{}).forEach(order=>{const p=node('p');p.append(link(order.label,order.url));orderDetails.append(p);});
            const last=item.last_link?link(new Intl.DateTimeFormat(document.documentElement.lang||undefined).format(new Date(item.last_link.date)),item.last_link.url):node('span','—');
            const values=[name,node('span',t(item.kind_key==='account'?'Customer account':'Guest'),'tfwc-customer-badge is-'+item.kind_key),item.email?link(item.email,'mailto:'+item.email):node('span','—'),node('span',item.city||'—'),node('strong',numbers.format(item.quantity)),orderDetails,last];
            values.forEach(value=>{const td=node('td');td.append(value);row.append(td);});body.append(row);
        });list.append(table);
    };
    const helpToggle = document.getElementById('tfwc-buyer-help-toggle');
    helpToggle?.addEventListener('click', () => {
        const details = document.getElementById('tfwc-buyer-help-details');
        details.hidden = !details.hidden;
        helpToggle.setAttribute('aria-expanded', String(!details.hidden));
    });
    if(buyerForm){
        buyerForm.addEventListener('submit',event=>{event.preventDefault();startBuyers();});
        buyerForm.elements.category.addEventListener('change',()=>{if(Number(buyerForm.elements.category.value)){lookupSequence++;productId=0;productLabel='';productQuery.value='';choices.replaceChildren();selection.textContent='';startBuyers();}else if(!productId&&buyerMode){document.getElementById('tfwc-clear-buyer-filter').click();}});
        document.getElementById('tfwc-clear-buyer-filter').addEventListener('click',()=>{if(!discardEdits())return;lookupSequence++;clearTimeout(lookupTimer);detailSequence++;panel.hidden=true;panel.replaceChildren();selected=null;const url=new URL(location.href);url.searchParams.delete('customer');history.replaceState(null,'',url);buyerForm.reset();productId=0;productLabel='';choices.replaceChildren();selection.textContent='';switchMode(false);page=1;load();});
        productQuery.addEventListener('input',()=>{clearTimeout(lookupTimer);const term=productQuery.value.trim(),sequence=++lookupSequence;choices.replaceChildren();if(term.length<2)return;
            lookupTimer=setTimeout(async()=>{choices.setAttribute('aria-busy','true');try{const url=new URL(cfg.product_search_url);url.searchParams.set('search',term);const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{'X-WP-Nonce':cfg.nonce}});const data=await response.json();if(sequence!==lookupSequence)return;if(!response.ok)throw new Error(data.message||t('The request failed. Please try again.'));if(!data.items.length)choices.append(node('p',t('No products found.')));data.items.forEach(item=>{const choice=button(item.label,()=>{productId=item.id;productLabel=item.label;buyerForm.elements.category.value='0';selection.textContent=t('Selected product')+': '+productLabel;choices.replaceChildren();startBuyers();});choices.append(choice);});}catch(error){if(sequence===lookupSequence)fail(error);}finally{if(sequence===lookupSequence)choices.removeAttribute('aria-busy');}},300);
        });
    }
    const load = async () => {
        const sequence = ++listSequence; message.textContent = t('Loading…'); list.setAttribute('aria-busy', 'true');
        const params = new URLSearchParams(new FormData(search)); params.set('page', page);
        if(buyerMode){new FormData(buyerForm).forEach((value,key)=>params.set(key,value));params.set('product',productId);}
        try {
            const result = await api((buyerMode?'/buyers':'')+'?' + params); if (sequence !== listSequence) return;
            if(buyerMode){renderBuyers(result.items);selection.textContent=t('Matching purchases')+': '+result.title;}else renderList(result.items); pager.replaceChildren();
            const prev = button('Previous', () => { page--; load(); }), next = button('Next', () => { page++; load(); });
            prev.disabled = page <= 1; next.disabled = page >= result.pages;
            pager.append(prev, node('span', `${t('Page')} ${page} / ${Math.max(1, result.pages)} · ${result.total}`), next); message.textContent = '';
        } catch (error) { if (sequence === listSequence) { list.replaceChildren();pager.replaceChildren();fail(error); } } finally { if (sequence === listSequence) list.removeAttribute('aria-busy'); }
    };
    const address = (kind, data) => {
        const section = node('section'); section.append(node('h3', t(kind === 'billing' ? 'Billing address' : 'Shipping address')));
        const a = data.addresses[kind] || {}, lines = [ [a.first_name, a.last_name].filter(Boolean).join(' '), a.company, a.address_1, a.address_2, [a.postcode, a.city].filter(Boolean).join(' '), a.state, cfg.countries[a.country] || a.country ].filter(Boolean);
        const content = node('address'); if (!lines.length) content.append(node('p', '—')); lines.forEach(line => content.append(node('div', line))); section.append(content); return section;
    };
    const show = async id => {
        if (!discardEdits()) return;
        list.querySelectorAll('tbody tr').forEach(row => row.classList.toggle('is-selected', Number(row.dataset.customerId) === Number(id)));
        const sequence = ++detailSequence; selected = id; panel.hidden = false; panel.replaceChildren(node('p', t('Loading…'))); panel.focus();
        const url = new URL(location.href); url.searchParams.set('customer', id); history.replaceState(null, '', url);
        try { const data = await api('/' + id + '?page=' + detailPage); if (sequence === detailSequence) renderDetail(data); } catch (error) { if (sequence === detailSequence) { panel.replaceChildren(button('Close', close)); fail(error); } }
    };
    const renderDetail = data => {
        panel.replaceChildren(); const header = node('div', undefined, 'tfwc-customer-panel-header'); header.append(node('h2', data.name || data.email), button('Close', close)); panel.append(header);
        const copyStatus = node('span', '', 'tfwc-copy-status'); copyStatus.setAttribute('role','status'); copyStatus.setAttribute('aria-live','polite');
        const permalink = button('Copy link', async () => {
            try {
                if (!navigator.clipboard?.writeText) throw new Error('clipboard-unavailable');
                await navigator.clipboard.writeText(detailLink(data.id)); permalink.textContent = t('Link copied ✓'); copyStatus.textContent = t('Link copied ✓');
            } catch (_) {
                copyStatus.textContent = t('Copy failed. Copy the link below manually.');
                let fallback = panel.querySelector('.tfwc-copy-fallback');
                if (!fallback) { fallback = node('input', undefined, 'tfwc-copy-fallback'); fallback.type = 'text'; fallback.readOnly = true; fallback.setAttribute('aria-label', t('Copy link')); copyStatus.after(fallback); }
                fallback.value = detailLink(data.id); fallback.focus(); fallback.select();
            }
        });
        const copyTools = node('div', undefined, 'tfwc-customer-copy'); copyTools.append(permalink, copyStatus); panel.append(copyTools);
        panel.append(node('p', t(data.kind === 'account' ? 'Customer account' : 'Guest'), 'tfwc-customer-badge is-' + data.kind));
        const contacts = node('dl', undefined, 'tfwc-customer-contacts');
        if (data.email) { const dd = node('dd'); dd.append(link(data.email, 'mailto:' + data.email)); contacts.append(node('dt', t('Email') + ':'), dd); }
        if (data.phone) { const dd = node('dd'); dd.append(data.phone_uri ? link(data.phone, data.phone_uri) : document.createTextNode(data.phone)); contacts.append(node('dt', t('Phone') + ':'), dd); }
        panel.append(contacts);
        if (data.address_notice) panel.append(node('p', data.address_notice));
        if (data.kind === 'guest') panel.append(node('p', t('Guest orders are grouped by billing email. This does not confirm a shared identity. Addresses below come from the latest accessible order.')));
        if (data.source) panel.append(node('p', t('Address source') + ': '), link('#' + data.source.number + ' · ' + data.source.date, data.source.url));
        const addresses = node('div', undefined, 'tfwc-customer-addresses'); addresses.append(address('billing', data), address('shipping', data)); panel.append(addresses);
        if (data.editable) panel.append(button('Edit addresses', () => edit(data)));
        const actions = node('div', undefined, 'tfwc-customer-copy');
        if(cfg.export_url){const url=new URL(cfg.export_url);url.searchParams.set('customer',data.id);const a=link(t('Export this customer'),url.href);a.className='button';actions.append(a);}
        if(cfg.buyers_url){const url=new URL(cfg.buyers_url);url.searchParams.set('customer',data.id);const a=link(t('Purchased products'),url.href);a.className='button';actions.append(a);}
        panel.append(actions);
        panel.append(node('h3', t('Orders')));
        if (!data.orders.length) panel.append(node('p', t('No orders found.')));
        const orderList = node('div', undefined, 'tfwc-customer-orders');
        data.orders.forEach(order => { const card = node('article', undefined, 'tfwc-customer-order'); card.append(link('#' + order.number, order.url), node('span', order.date), node('span', order.status), node('strong', order.total)); orderList.append(card); });
        panel.append(orderList);
        const navigation = node('nav'); if (detailPage > 1) navigation.append(button('Previous', () => { detailPage--; show(selected); })); if (detailPage < data.pages) navigation.append(button('More orders', () => { detailPage++; show(selected); })); panel.append(navigation);
    };
    const edit = data => {
        const form = node('form'), fields = {first_name:'First name', last_name:'Last name', company:'Company', address_1:'Address line 1', address_2:'Address line 2', postcode:'Postcode', city:'City', state:'State / region', country:'Country'};
        form.className = 'tfwc-address-editor'; form.dataset.dirty = 'false';
        const formError = node('p', '', 'tfwc-address-error'); formError.setAttribute('role','alert'); formError.tabIndex = -1; form.append(formError);
        form.append(node('p', t('Address changes apply to the customer account only. Past orders are unchanged.')));
        ['billing','shipping'].forEach(kind => {
            const fieldset = node('fieldset'); fieldset.append(node('legend', t(kind === 'billing' ? 'Billing address' : 'Shipping address')));
            Object.entries(fields).forEach(([key, label]) => {
                const wrapper = node('label', t(label)); const input = node(key === 'country' ? 'select' : 'input'); input.name = kind + ':' + key;
                if (key === 'country') { const countries = {'':'—', ...cfg.countries}; Object.entries(countries).forEach(([value, name]) => { const option = node('option', name); option.value = value; input.append(option); }); } else { input.type = 'text'; input.maxLength = 200; }
                input.value = data.addresses[kind][key] || ''; wrapper.append(input); wrapper.dataset.field = key; fieldset.append(wrapper);
            }); form.append(fieldset);
        });
        const countryFields = ['billing', 'shipping'];
        countryFields.forEach(kind => {
            const country = form.elements[kind + ':country'];
            const updateState = () => {
                const previous = form.elements[kind + ':state'], value = previous.value, states = cfg.states[country.value];
                const replacement = node(states && Object.keys(states).length ? 'select' : 'input'); replacement.name = kind + ':state';
                if (replacement.tagName === 'SELECT') { Object.entries({'':'—', ...states}).forEach(([key, label]) => { const option = node('option', label); option.value = key; replacement.append(option); }); }
                else { replacement.type = 'text'; replacement.maxLength = 200; }
                replacement.value = value; previous.replaceWith(replacement);
            };
            country.addEventListener('change', updateState); updateState();
        });
        const actions = node('div', undefined, 'tfwc-address-actions'), dirty = node('span', '', 'tfwc-unsaved'); dirty.setAttribute('role','status');
        const save = node('button', t('Save addresses'), 'button button-primary'); save.type = 'submit';
        const cancel = button('Cancel', () => { if (discardEdits()) { renderDetail(data); panel.querySelector('button')?.focus(); } });
        actions.append(dirty, save, cancel); form.append(actions);
        form.addEventListener('input', () => { form.dataset.dirty = 'true'; dirty.textContent = t('Unsaved changes'); });
        form.addEventListener('change', () => { form.dataset.dirty = 'true'; dirty.textContent = t('Unsaved changes'); });
        form.addEventListener('submit', async event => {
            event.preventDefault(); save.disabled = true; cancel.disabled = true; save.textContent = t('Saving…'); formError.textContent = ''; form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid')); form.querySelectorAll('.tfwc-field-error').forEach(field => field.remove()); const payload = {revision:data.revision, billing:{}, shipping:{}};
            new FormData(form).forEach((value, name) => { const [kind,key] = name.split(':'); payload[kind][key] = value; });
            try { const updated = await api('/' + data.id + '/addresses', payload); if (selected !== data.id) return; renderDetail(updated); await load(); message.textContent = t('Address saved.'); } catch (error) {
                formError.textContent = error.message; save.disabled = false; cancel.disabled = false; save.textContent = t('Save addresses');
                const field = error.field ? form.elements[error.field] : null;
                if (field) { field.setAttribute('aria-invalid','true'); let inline = field.parentElement.querySelector('.tfwc-field-error'); if (!inline) { inline = node('span', undefined, 'tfwc-field-error'); field.after(inline); } inline.textContent = error.message; field.focus(); field.scrollIntoView({block:'center'}); }
                else { formError.focus(); formError.scrollIntoView({block:'center'}); }
            }
        }); panel.replaceChildren(node('h2', t('Edit addresses')), form); form.querySelector('input')?.focus();
    };
    const columnSettings = document.getElementById('tfwc-customer-columns');
    columns.forEach(key => { const label = node('label'), checkbox = node('input'); checkbox.type = 'checkbox'; checkbox.checked = enabled.has(key); checkbox.disabled = key === 'Name'; checkbox.addEventListener('change', () => { checkbox.checked ? enabled.add(key) : enabled.delete(key); try { localStorage.setItem(preferenceKey, JSON.stringify([...enabled])); } catch (_) {} list.querySelectorAll('[data-column]').forEach(cell => { cell.hidden = !enabled.has(cell.dataset.column); }); }); label.append(checkbox, document.createTextNode(t(key))); columnSettings.append(label); });
    search.addEventListener('submit', event => { event.preventDefault(); page = 1; load(); });
    load(); const initial = new URL(location.href).searchParams.get('customer'); if (/^[1-9]\d*$/.test(initial || '')) show(Number(initial));
})();
