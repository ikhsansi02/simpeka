        (() => {
            const addModal = document.getElementById('employeeModal');
            const actionModal = document.getElementById('employeeActionModal');
            const openAdd = document.getElementById('openEmployeeModal');
            const closeAddButton = document.getElementById('closeEmployeeModal');
            const closeActionButton = document.getElementById('closeEmployeeActionModal');
            let addReturnFocus = null;
            let actionReturnFocus = null;

            const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
            const focusFirst = modal => {
                const target = modal.querySelector('.employee-modal-close') || modal.querySelector(focusableSelector) || modal.querySelector('[role="dialog"]');
                target?.focus();
            };
            const trapFocus = (event, modal) => {
                if (event.key !== 'Tab' || !modal?.classList.contains('is-open')) return;
                const dialog = modal.querySelector('[role="dialog"]');
                if (!dialog) return;
                const items = [...dialog.querySelectorAll(focusableSelector)].filter(item => item.getClientRects().length > 0);
                if (!items.length) {
                    event.preventDefault();
                    dialog?.focus();
                    return;
                }
                const first = items[0], last = items[items.length - 1];
                if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
                    event.preventDefault(); last.focus();
                } else if (!event.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
                    event.preventDefault(); first.focus();
                }
            };
            const restoreFocus = element => {
                if (element?.isConnected) element.focus();
            };
            const closeAdd = () => {
                if (!addModal?.classList.contains('is-open')) return;
                addModal.classList.remove('is-open');
                addModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('employee-modal-open');
                restoreFocus(addReturnFocus);
                addReturnFocus = null;
            };
            const closeAction = () => {
                if (!actionModal?.classList.contains('is-open')) return;
                actionModal.classList.remove('is-open');
                actionModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('employee-modal-open');
                restoreFocus(actionReturnFocus);
                actionReturnFocus = null;
            };
            const openAction = async (url, title, trigger) => {
                const content = actionModal?.querySelector('#employeeActionModalContent');
                const modalTitle = actionModal?.querySelector('#employeeActionModalTitle');
                if (!actionModal || !content || !modalTitle) return;
                actionReturnFocus = trigger || document.activeElement;
                actionModal.classList.add('is-open');
                actionModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('employee-modal-open');
                modalTitle.textContent = title;
                document.getElementById('employeeActionModalDescription').textContent = 'Informasi karyawan';
                content.innerHTML = '<div class="employee-modal-loading" role="status">Memuat...</div>';
                focusFirst(actionModal);
                try {
                    const modalUrl = new URL(url, window.location.origin);
                    modalUrl.searchParams.set('modal', '1');
                    const response = await fetch(modalUrl, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                    if (!response.ok) throw new Error('Gagal memuat data karyawan.');
                    const html = await response.text();
                    content.innerHTML = html;
                    content.querySelectorAll('form').forEach(form => {
                        form.addEventListener('submit', async event => {
                            event.preventDefault();
                            content.querySelector('.employee-modal-inline-error')?.remove();
                            const submit = form.querySelector('[type="submit"]');
                            if (submit) {
                                submit.disabled = true;
                                submit.dataset.originalText = submit.textContent;
                                submit.textContent = 'Menyimpan...';
                            }
                            try {
                                const result = await fetch(form.action, {
                                    method: 'POST',
                                    body: new FormData(form),
                                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
                                });
                                if (result.ok) {
                                    window.location.reload();
                                    return;
                                }
                                if (result.status === 422) {
                                    const data = await result.json();
                                    const box = document.createElement('div');
                                    box.className = 'employee-modal-inline-error';
                                    box.setAttribute('role', 'alert');
                                    const heading = document.createElement('strong');
                                    heading.textContent = 'Periksa kembali data yang diisi.';
                                    const list = document.createElement('ul');
                                    Object.values(data.errors || {}).flat().forEach(message => {
                                        const item = document.createElement('li');
                                        item.textContent = message;
                                        list.appendChild(item);
                                    });
                                    box.append(heading, list);
                                    form.prepend(box);
                                    box.tabIndex = -1;
                                    box.focus();
                                } else {
                                    throw new Error('Data gagal disimpan. Coba lagi.');
                                }
                            } catch (error) {
                                const box = document.createElement('div');
                                box.className = 'employee-modal-inline-error';
                                box.setAttribute('role', 'alert');
                                box.textContent = error.message;
                                form.prepend(box);
                                box.tabIndex = -1;
                                box.focus();
                            } finally {
                                if (submit) {
                                    submit.disabled = false;
                                    submit.textContent = submit.dataset.originalText;
                                }
                            }
                        });
                    });
                    const status = content.querySelector('#status_kepegawaian');
                    if (status) {
                        const exit = content.querySelector('#exit-details');
                        const suspension = content.querySelector('#suspension-details');
                        const exitInputs = [content.querySelector('#tanggal_keluar'), content.querySelector('#alasan_keluar')];
                        const suspensionInputs = [content.querySelector('#tanggal_mulai_skors'), content.querySelector('#tanggal_akhir_skors'), content.querySelector('#alasan_skors')];
                        const toggle = () => {
                            const leaving = ['Resign', 'Diberhentikan', 'Kontrak Berakhir'].includes(status.value);
                            const suspended = status.value === 'Skors';
                            if (exit) exit.style.display = leaving ? 'grid' : 'none';
                            if (suspension) suspension.style.display = suspended ? 'grid' : 'none';
                            exitInputs.forEach(input => { if (input) input.required = leaving; });
                            suspensionInputs.forEach(input => { if (input) input.required = suspended; });
                        };
                        status.addEventListener('change', toggle);
                        toggle();
                    }
                } catch (error) {
                    content.textContent = '';
                    const box = document.createElement('div');
                    box.className = 'employee-modal-inline-error';
                    box.setAttribute('role', 'alert');
                    box.textContent = error.message;
                    content.appendChild(box);
                    box.tabIndex = -1;
                    box.focus();
                }
            };

            openAdd?.addEventListener('click', () => {
                if (!addModal) return;
                addReturnFocus = openAdd;
                addModal.classList.add('is-open');
                addModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('employee-modal-open');
                focusFirst(addModal);
            });
            closeAddButton?.addEventListener('click', closeAdd);
            document.getElementById('cancelEmployeeModal')?.addEventListener('click', closeAdd);
            addModal?.addEventListener('click', event => { if (event.target === addModal) closeAdd(); });
            closeActionButton?.addEventListener('click', closeAction);
            actionModal?.addEventListener('click', event => { if (event.target === actionModal) closeAction(); });
            document.addEventListener('click', event => {
                if (!(event.target instanceof Element)) return;
                if (event.target.closest('[data-close-employee-modal]')) {
                    closeAction();
                    return;
                }
                const button = event.target.closest('[data-employee-modal-url]');
                if (button) openAction(button.dataset.employeeModalUrl, button.dataset.modalTitle || 'Informasi Karyawan', button);
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    if (actionModal?.classList.contains('is-open')) closeAction();
                    else if (addModal?.classList.contains('is-open')) closeAdd();
                }
                if (actionModal?.classList.contains('is-open')) trapFocus(event, actionModal);
                else if (addModal?.classList.contains('is-open')) trapFocus(event, addModal);
            });
            if (addModal?.dataset.reopen === 'true') {
                addReturnFocus = openAdd;
                addModal.classList.add('is-open');
                addModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('employee-modal-open');
                focusFirst(addModal);
            }
        })();