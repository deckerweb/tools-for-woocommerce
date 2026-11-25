/* Native media selection; profile saving remains a standard nonce-protected form. */
(() => {
    document.addEventListener('submit', (event) => {
        if (!event.target.matches('form.ddw-twc-pdf-action') || event.defaultPrevented) return;
        const message = event.submitter?.dataset.confirm;
        if (!message) return;
        const field = event.target.querySelector('[name="confirmed"]');
        if (field) field.value = '0';
        if (!window.confirm(message)) { event.preventDefault(); return; }
        if (field) field.value = '1';
    });
    const button = document.getElementById('tfwc-pdf-logo-pick');
    const field = document.getElementById('pdf_logo');
    if (!button || !field || !window.wp?.media) return;
    const label = document.getElementById('tfwc-pdf-logo-name');
    const clear = document.getElementById('tfwc-pdf-logo-clear');
    clear?.addEventListener('click', () => { field.value = '0'; if (label) label.textContent = clear.dataset.empty; });
    button.addEventListener('click', () => {
        const frame = wp.media({ multiple: false, library: { type: ['image/png', 'image/jpeg'] } });
        frame.on('select', () => {
            const image = frame.state().get('selection').first()?.toJSON();
            if (image && ['image/png', 'image/jpeg'].includes(image.mime)) {
                field.value = image.id;
                if (label) label.textContent = image.title || image.filename;
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        frame.open();
    });
})();
