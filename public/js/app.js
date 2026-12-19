// A form that carries data-once is sent once: the first submit disables its button
// and gives it a label that says what is happening, so a double click cannot send
// the same form twice.
document.addEventListener('submit', function (event) {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-once')) {
        return;
    }

    if (form.dataset.submitted === 'yes') {
        event.preventDefault();

        return;
    }

    form.dataset.submitted = 'yes';

    const button = form.querySelector('button[type="submit"]');

    if (!button) {
        return;
    }

    button.disabled = true;
    button.textContent = form.dataset.savingLabel || 'جارٍ الحفظ…';
});
