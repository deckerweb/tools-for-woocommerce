/* Keep saved feed generation distinct from unsaved form edits. */
(($) => {
    'use strict';
    const form = document.getElementById('tfwc-feed-config'), build = document.getElementById('tfwc-feed-build');
    if (!form || !build) return;
    const update = () => {
        ['gtin','brand','mpn'].forEach(field => {
            const source = form.elements['feed[' + field + '_source]'], key = form.elements['feed[' + field + '_key]'];
            if (source && key) { key.readOnly = !['meta','attribute'].includes(source.value); key.setAttribute('aria-disabled', String(key.readOnly)); }
        });
    };
    const note = document.createElement('p'); note.className = 'description'; note.setAttribute('role','status'); build.append(note);
    $(form).on('input change', () => { update(); build.querySelector('button').disabled = true; note.textContent = tfwcFeed.saveFirst; });
    update();
})(jQuery);
