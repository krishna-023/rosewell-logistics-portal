// Public-site enhancements live here; navigation and quote forms are standard Laravel routes.
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-scroll-top]');
    if (link) window.scrollTo({ top: 0, behavior: 'smooth' });
});


// Branded confirmation dialog for destructive actions throughout the portal.
(() => {
    const dialog = document.getElementById('site-confirm-dialog');
    if (!dialog) return;
    const message = document.getElementById('confirm-message');
    const continueButton = document.getElementById('confirm-continue');
    let pendingForm = null;
    let pendingSubmitter = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;
            return;
        }
        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter || null;
        message.textContent = form.dataset.confirm;
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', 'open');
    });

    const close = () => {
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
        pendingForm = null;
        pendingSubmitter = null;
    };
    dialog.querySelectorAll('[data-confirm-cancel]').forEach((button) => button.addEventListener('click', close));
    continueButton?.addEventListener('click', () => {
        const form = pendingForm;
        const submitter = pendingSubmitter;
        close();
        if (!form) return;
        form.dataset.confirmed = '1';
        if (typeof form.requestSubmit === 'function') {
            if (submitter) form.requestSubmit(submitter);
            else form.requestSubmit();
        } else form.submit();
    });
    dialog.addEventListener('click', (event) => { if (event.target === dialog) close(); });
    dialog.addEventListener('close', () => { pendingForm = null; pendingSubmitter = null; });
})();
