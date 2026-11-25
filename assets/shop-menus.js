/* Site-wide shop navigation preferences; changes take effect only after saving. */
(() => {
    'use strict';
    // Use WooCommerce's public pages filter before its app changes menu classes.
    if (window.tfwcAnalyticsMenus && window.wp?.hooks) {
        window.wp.hooks.addFilter('woocommerce_admin_pages_list', 'tools-for-woocommerce/shop-menus', pages => {
            const navigation = window.tfwcAnalyticsMenus;
            const decorate = (page, path) => ({...page, path, wpOpenMenu:navigation[path].parent, wpMenuUrl:navigation[path].url});
            return pages.flatMap(page => {
                if (page.path === '/analytics/:report') {
                    // Concrete routes keep per-report destinations during WooCommerce SPA navigation.
                    const reports = Object.keys(navigation).filter(path => !pages.some(candidate => candidate.path === path));
                    return [...reports.map(path => {
                        const entry = decorate(page,path);
                        if (typeof page.breadcrumbs === 'function') entry.breadcrumbs = props => page.breadcrumbs({...props,match:{...props.match,params:{...props.match?.params,report:path.split('/').pop()}}});
                        return entry;
                    }),page];
                }
                return navigation[page.path] ? decorate(page,page.path) : page;
            });
        });
    }
    const form = document.getElementById('tfwc-shop-menus-form');
    if (!form || typeof tfwcShopMenus === 'undefined') return;
    const labels = tfwcShopMenus, split = document.getElementById('tfwc-menu-split'), preview = document.getElementById('tfwc-menu-preview');
    const container = form.querySelector('.tfwc-menu-table'), head = container.querySelector('thead').cloneNode(true);
    const entries = [...container.querySelectorAll('tr[data-entry]')];
    let dragging = null, marker = null;
    const rows = () => [...container.querySelectorAll('tr[data-entry]')];
    const title = row => row.querySelector('[data-menu-label]').value.trim() || row.dataset.label;
    // Grouped reports inherit the Analytics entry's destination, never a fixed Shop area.
    const analyticsArea = () => {
        const anchor = entries.find(row => row.dataset.analyticsRoot === '1');
        const destination = anchor?.querySelector('select').value;
        return ['shop','management','hidden'].includes(destination) ? destination : 'shop';
    };
    const area = row => row.querySelector('select').value === 'hidden' ? 'hidden' : split.checked ? (row.querySelector('select').value === 'grouped' ? analyticsArea() : row.querySelector('select').value) : row.dataset.parent;
    const parents = [...new Map(entries.map(row => [row.dataset.parent, {label:row.dataset.parentLabel,order:Number(row.dataset.parentOrder)}])).entries()].sort((a,b)=>a[1].order-b[1].order);
    const announce = () => { document.getElementById('tfwc-menu-order-status').textContent = labels.moved; };
    const refresh = () => {
        preview.replaceChildren();
        container.querySelectorAll('[data-zone]').forEach(section => {
            const body = section.querySelector('tbody'), items = [...body.querySelectorAll('tr[data-entry]')];
            section.querySelector('[data-empty]').hidden = items.length > 0;
            const summary = document.createElement('section'), heading = document.createElement('h3'), list = document.createElement('ul');
            heading.textContent = section.dataset.title; summary.append(heading,list); preview.append(summary);
            items.forEach((row,index) => {
                row.classList.toggle('tfwc-menu-stripe', index % 2 === 0);
                row.querySelector('[data-home-field]').value = row.dataset.home;
                row.querySelector('[data-move=up]').disabled = rows().indexOf(row) === 0;
                row.querySelector('[data-move=down]').disabled = rows().indexOf(row) === rows().length - 1;
                row.querySelector('strong').textContent = title(row);
                const item = document.createElement('li'); item.textContent = title(row);
                if (row.querySelector('select').value === 'grouped') item.textContent += ' · ' + labels.grouped;
                list.append(item);
            });
        });
    };
    const regroup = () => {
        const ordered = rows().length ? rows() : entries;
        container.replaceChildren();
        const groups = split.checked ? [['shop',labels.shop],['management',labels.management],['hidden',labels.hidden]] : [...parents.map(([key,v])=>[key,v.label]),['hidden',labels.hidden]];
        groups.forEach(([key,name]) => {
            const section = document.createElement(key === 'hidden' ? 'details' : 'section');
            section.dataset.zone = key; section.dataset.title = name; section.className = 'tfwc-menu-zone';
            const heading = document.createElement(key === 'hidden' ? 'summary' : 'h2'); heading.textContent = name; section.append(heading);
            const help = document.createElement('p'); help.textContent = labels[key + 'Help'] || labels.native; section.append(help);
            const scroll = document.createElement('div'); scroll.className = 'tfwc-menu-scroll';
            const table = document.createElement('table'); table.className = 'widefat'; table.append(head.cloneNode(true));
            const body = document.createElement('tbody'); table.append(body); scroll.append(table); section.append(scroll);
            const empty = document.createElement('p'); empty.dataset.empty = ''; empty.className = 'tfwc-menu-empty'; empty.textContent = labels.empty; section.append(empty);
            ordered.filter(row=>area(row)===key).forEach(row=>body.append(row));
            container.append(section);
        });
        refresh();
    };
    const move = (row, zone, before = null) => {
        if (!zone || (zone.dataset.zone === 'hidden' && row.dataset.protected === '1')) return false;
        if (!split.checked && zone.dataset.zone !== 'hidden' && zone.dataset.zone !== row.dataset.parent) return false;
        const destination = zone.dataset.zone, select = row.querySelector('select');
        // Keeping Analytics grouping when sorting inside Shop; crossing a boundary explicitly changes it.
        if (destination === 'hidden') select.value = 'hidden';
        else if (split.checked) {
            if (!(select.value === 'grouped' && destination === area(row))) select.value = destination;
            row.dataset.home = select.value;
        } else select.value = 'show';
        zone.querySelector('tbody').insertBefore(row, before); regroup(); announce(); return true;
    };
    container.addEventListener('click', event => {
        const original = event.target.closest('[data-original-label]');
        if (original) { original.closest('tr').querySelector('[data-menu-label]').value = ''; refresh(); return; }
        const button = event.target.closest('[data-move]'); if (!button) return;
        const row = button.closest('tr'), all = rows(), index = all.indexOf(row), up = button.dataset.move === 'up', target = all[index + (up ? -1 : 1)];
        if (target) move(row,target.closest('[data-zone]'),up ? target : target.nextElementSibling);
        (button.disabled ? row.querySelector('[data-move='+(up?'down':'up')+']') : button).focus();
    });
    container.addEventListener('input', event => { if (event.target.matches('[data-menu-label]')) refresh(); });
    container.addEventListener('change', event => {
        if (!event.target.matches('select')) return;
        const row = event.target.closest('tr'); if (split.checked && event.target.value !== 'hidden') row.dataset.home = event.target.value;
        regroup(); row.querySelector('select').focus(); announce();
    });
    split.addEventListener('change', () => {
        rows().forEach(row => {
            const select = row.querySelector('select'), hidden = select.value === 'hidden';
            if (select.value !== 'show' && !hidden) row.dataset.home = select.value;
            const choices = split.checked ? ['shop','management',...(row.dataset.default === 'grouped' ? ['grouped'] : []),'hidden'] : ['show','hidden'];
            select.replaceChildren(); choices.filter(key=>!(row.dataset.protected==='1'&&key==='hidden')).forEach(key=>{const option=document.createElement('option');option.value=key;option.textContent=labels[key];select.append(option);});
            select.value = hidden ? 'hidden' : split.checked ? row.dataset.home : 'show';
        }); regroup();
    });
    const clear = () => { container.querySelectorAll('.is-drop-before,.is-drop-after,.is-drop-zone,.is-dragging').forEach(el=>el.classList.remove('is-drop-before','is-drop-after','is-drop-zone','is-dragging')); marker=null; };
    container.addEventListener('dragstart', event => {
        const handle = event.target.closest('.tfwc-drag-handle'); if (!handle) { event.preventDefault(); return; }
        dragging=handle.closest('tr'); dragging.classList.add('is-dragging'); event.dataTransfer.effectAllowed='move'; event.dataTransfer.setData('text/plain',dragging.dataset.entry);
    });
    container.addEventListener('dragover', event => {
        if (!dragging) return;
        const zone=event.target.closest('[data-zone]'); if (!zone || (zone.dataset.zone==='hidden'&&dragging.dataset.protected==='1') || (!split.checked&&zone.dataset.zone!=='hidden'&&zone.dataset.zone!==dragging.dataset.parent)) return;
        event.preventDefault(); event.dataTransfer.dropEffect='move';
        container.querySelectorAll('.is-drop-before,.is-drop-after,.is-drop-zone').forEach(el=>el.classList.remove('is-drop-before','is-drop-after','is-drop-zone'));
        const row=event.target.closest('tr[data-entry]'); const after=row&&event.clientY>row.getBoundingClientRect().top+row.getBoundingClientRect().height/2;
        if (row&&row!==dragging) row.classList.add(after?'is-drop-after':'is-drop-before'); else zone.classList.add('is-drop-zone');
        marker={zone,before:row&&row!==dragging?(after?row.nextElementSibling:row):null};
    });
    container.addEventListener('drop',event=>{if(!dragging)return;event.preventDefault();const zone=event.target.closest('[data-zone]');if(marker&&zone===marker.zone)move(dragging,zone,marker.before);clear();dragging=null;});
    container.addEventListener('dragend',()=>{clear();dragging=null;});
    form.addEventListener('submit',event=>{if(event.submitter?.value==='reset'&&!window.confirm(labels.reset))event.preventDefault();});
    regroup();
})();
