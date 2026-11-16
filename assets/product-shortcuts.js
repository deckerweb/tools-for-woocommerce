jQuery(function ($) {
    const search = document.getElementById('tfwc-quicknav-products');
    const list = document.querySelector('.ddw-twc-product-selection');
    const message = document.querySelector('.ddw-twc-product-picker-message');
    if (!search || !list || !message) return;

    const $search = $(search);
    const picker = search.parentElement;

    function focusSearch() {
        picker.querySelector('[role="combobox"]')?.focus();
    }

    $search.on('select2:select', (event) => {
        const { id, text } = event.params.data;
        $search.val('').trigger('change');
        if (Array.from(list.querySelectorAll('input')).some((input) => input.value === id)) return;
        if (list.children.length >= 15) {
            message.textContent = message.dataset.limitMessage;
            return;
        }

        const row = document.createElement('li');
        const name = document.createElement('span');
        name.textContent = text;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'button-link';
        remove.textContent = '×';
        remove.setAttribute('aria-label', list.dataset.removeLabel.replace('%s', () => text));
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = list.dataset.fieldName;
        input.value = id;
        row.append(name, remove, input);
        list.append(row);
        message.textContent = '';
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = button.closest('li');
        const next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        message.textContent = '';
        if (next) next.querySelector('button').focus();
        else focusSearch();
    });
});
