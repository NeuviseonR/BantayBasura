(() => {
    const toast = document.getElementById('staffToast');
    let toastTimer;
    const showToast = (message) => {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove('visible'), 2800);
    };

    const adminModal = document.getElementById('adminPrototypeModal');
    const adminModalTitle = document.getElementById('adminPrototypeTitle');
    const adminModalContent = document.getElementById('adminPrototypeContent');
    const openAdminModal = (key, title) => {
        const template = document.getElementById(key);
        if (!adminModal || !template || !adminModalContent) return;
        adminModalTitle.textContent = title || document.querySelector(`[data-admin-open="${key}"]`)?.textContent.trim() || 'Details';
        adminModalContent.replaceChildren(template.content.cloneNode(true));
        adminModal.classList.add('is-open');
        adminModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('admin-modal-open');
        adminModal.querySelector('[data-admin-close]')?.focus();
    };
    const closeAdminModal = () => {
        if (!adminModal) return;
        adminModal.classList.remove('is-open');
        adminModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('admin-modal-open');
    };

    document.addEventListener('click', (event) => {
        const adminOpen = event.target.closest('[data-admin-open]');
        if (adminOpen) {
            event.preventDefault();
            openAdminModal(adminOpen.dataset.adminOpen, adminOpen.dataset.adminTitle);
        }
        if (event.target.closest('[data-admin-close]')) closeAdminModal();

        const demoAction = event.target.closest('[data-admin-demo-action]');
        if (demoAction) {
            showToast(demoAction.dataset.adminDemoAction || 'Preview action only — nothing was saved.');
        }
        const toastButton = event.target.closest('[data-demo-toast]');
        if (toastButton) showToast(toastButton.dataset.demoToast || 'This action is available in the integrated version.');

        if (event.target.closest('[data-sidebar-open]')) {
            document.getElementById('staffSidebar')?.classList.add('open');
            document.querySelector('.staff-sidebar-scrim')?.classList.add('visible');
        }
        if (event.target.closest('[data-sidebar-close]')) {
            document.getElementById('staffSidebar')?.classList.remove('open');
            document.querySelector('.staff-sidebar-scrim')?.classList.remove('visible');
        }
    });

    document.querySelectorAll('[data-table-search]').forEach((input) => {
        input.addEventListener('input', () => {
            const query = input.value.toLocaleLowerCase().trim();
            const table = input.closest('.staff-table-panel');
            table?.querySelectorAll('[data-table-row]').forEach((row) => {
                row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
            });
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-admin-preview-form]');
        if (!form) return;
        event.preventDefault();
        showToast('Manager setup preview complete. No account was created and no information was saved.');
        form.reset();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && adminModal?.classList.contains('is-open')) closeAdminModal();
    });
})();
