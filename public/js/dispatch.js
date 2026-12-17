(() => {
    const selectAll = document.getElementById('select-all');
    const checkboxes = () => [...document.querySelectorAll('.load-select')];

    selectAll?.addEventListener('change', () => {
        checkboxes().forEach((checkbox) => { checkbox.checked = selectAll.checked; });
    });
    document.getElementById('clear-selection')?.addEventListener('click', () => {
        checkboxes().forEach((checkbox) => { checkbox.checked = false; });
        if (selectAll) selectAll.checked = false;
    });

    document.addEventListener('change', (event) => {
        if (!event.target.matches('.load-select')) return;
        const boxes = checkboxes();
        if (selectAll) selectAll.checked = boxes.length > 0 && boxes.every((box) => box.checked);
    });

    const bulkForm = document.getElementById('bulk-form');
    bulkForm?.addEventListener('submit', (event) => {
        if (event.submitter?.dataset.deleteSelected === '1') {
            const selected = checkboxes().filter((box) => box.checked).length;
            if (!selected) {
                event.preventDefault();
                window.alert('Select at least one load first.');
                return;
            }
            if (!window.confirm(bulkForm.dataset.confirmDelete || 'Delete selected loads?')) event.preventDefault();
        }
        if (event.submitter?.formAction?.includes('/bulk/') && !checkboxes().some((box) => box.checked)) {
            event.preventDefault();
            window.alert('Select at least one load first.');
        }
    });

    const copyButton = document.getElementById('copy-excel');
    copyButton?.addEventListener('click', async () => {
        try {
            const response = await fetch(copyButton.dataset.copyUrl, {
                credentials: 'same-origin',
                headers: { 'Accept': 'text/plain' },
            });
            if (!response.ok) throw new Error('Could not prepare the spreadsheet rows.');
            await navigator.clipboard.writeText(await response.text());
            copyButton.textContent = 'Copied filtered loads';
            window.setTimeout(() => { copyButton.textContent = 'Copy filtered rows for Excel'; }, 1600);
        } catch (error) {
            window.alert('Copy was blocked by the browser. Use Export XLSX or Export CSV instead.');
        }
    });

    // Animated create/edit modal. The server still validates and persists every field.
    const dialog = document.getElementById('load-modal');
    const modalForm = document.getElementById('load-modal-form');
    if (!dialog || !modalForm) return;

    const createUrl = modalForm.action;
    const methodField = document.getElementById('load-modal-method');
    const updateUrlField = document.getElementById('modal-update-url');
    const title = document.getElementById('load-modal-title');
    const fieldNames = ['work_day', 'sequence', 'driver', 'company', 'load_number', 'invoice_number', 'status', 'pickup', 'delivery', 'amount', 'remarks_amount', 'notes', 'invoice_status'];
    const fieldIds = {
        work_day: 'modal-work-day', sequence: 'modal-sequence', driver: 'modal-driver', company: 'modal-company',
        load_number: 'modal-load-number', invoice_number: 'modal-invoice-number', status: 'modal-status', pickup: 'modal-pickup', delivery: 'modal-delivery',
        amount: 'modal-amount', remarks_amount: 'modal-remarks-amount', notes: 'modal-notes', invoice_status: 'modal-invoice-status',
    };

    const openModal = () => {
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', 'open');
        document.body.classList.add('modal-open');
    };
    const closeModal = () => {
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
        document.body.classList.remove('modal-open');
    };
    const resetForCreate = () => {
        modalForm.reset();
        modalForm.action = createUrl;
        methodField.disabled = true;
        updateUrlField.value = '';
        title.textContent = 'Create a load';
    };
    const openForEdit = (button) => {
        let values;
        try { values = JSON.parse(button.dataset.load || '{}'); }
        catch (error) { window.alert('This load could not be opened for editing. Refresh the page and try again.'); return; }
        resetForCreate();
        modalForm.action = button.dataset.updateUrl;
        methodField.disabled = false;
        updateUrlField.value = button.dataset.updateUrl;
        title.textContent = `Edit load ${values.load_number || ''}`.trim();
        fieldNames.forEach((name) => {
            const input = document.getElementById(fieldIds[name]);
            if (input) input.value = values[name] ?? '';
        });
        document.getElementById('modal-applied').checked = Boolean(values.applied_for_payment);
        openModal();
    };

    document.getElementById('add-load')?.addEventListener('click', () => { resetForCreate(); openModal(); });
    document.querySelectorAll('[data-edit-load]').forEach((button) => button.addEventListener('click', () => openForEdit(button)));
    dialog.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', closeModal));
    dialog.addEventListener('click', (event) => { if (event.target === dialog) closeModal(); });
    dialog.addEventListener('close', () => document.body.classList.remove('modal-open'));

    // Validation redirects preserve the draft and the update target, then reopen the dialog.
    if (dialog.dataset.oldUpdateUrl) {
        modalForm.action = dialog.dataset.oldUpdateUrl;
        methodField.disabled = false;
        title.textContent = 'Review load details';
    }
    if (dialog.dataset.autoOpen === '1') openModal();
})();
