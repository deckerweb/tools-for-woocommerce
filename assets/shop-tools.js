/* Match available columns and help to the chosen template; preserve selections per template. */
(() => {
    'use strict';
    const form = document.querySelector('form:has(input[value="ddw_twc_data_csv"]):has(select[name=kind])');
    if (!form) return;
    const kind = form.elements.kind, sets = {
        orders: ['order','date','status','name','kind','email','city','products','total','currency'],
        customers: ['name','kind','email','city','count','total','currency','first','last']
    }, saved = {}; let previous;
    const change = () => {
        if (previous) saved[previous] = [...form.querySelectorAll('[name="columns[]"]:checked')].map(c => c.value);
        const visible = sets[kind.value], checked = saved[kind.value] || visible;
        form.querySelectorAll('[name="columns[]"]').forEach(c => { c.closest('label').hidden = !visible.includes(c.value); c.disabled = !visible.includes(c.value); c.checked = checked.includes(c.value); });
        form.querySelectorAll('[data-customer-help]').forEach(e => e.hidden = kind.value !== 'customers'); previous = kind.value;
    };
    kind.addEventListener('change', change); change();
})();
