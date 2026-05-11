function showFieldError(input, message) {
    removeFieldError(input);
    input.classList.add('is-invalid');
    const error = document.createElement('small');
    error.className = 'field-error';
    error.textContent = message;
    input.insertAdjacentElement('afterend', error);
}

function removeFieldError(input) {
    input.classList.remove('is-invalid');
    const next = input.nextElementSibling;
    if (next && next.classList.contains('field-error')) {
        next.remove();
    }
}

function validateRequiredFields(form) {
    let isValid = true;
    form.querySelectorAll('[required]').forEach((input) => {
        removeFieldError(input);
        if (!String(input.value).trim()) {
            showFieldError(input, 'Kjo fushe eshte e detyrueshme.');
            isValid = false;
        }
    });
    return isValid;
}

function attachConfirmActions() {
    document.querySelectorAll('[data-confirm]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const message = link.getAttribute('data-confirm') || 'A jeni i sigurt?';
            showConfirmModal(message, () => {
                window.location.href = link.href;
            });
        });
    });
}

function attachTableSearch() {
    document.querySelectorAll('[data-table-search]').forEach((input) => {
        input.addEventListener('input', () => {
            const table = document.getElementById(input.dataset.tableSearch);
            if (!table) {
                return;
            }
            const term = input.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach((row) => {
                row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    });
}

function attachFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!validateRequiredFields(form)) {
                event.preventDefault();
            }
        });
    });
}

function highlightUnpaidRows() {
    document.querySelectorAll('tr[data-payment-status]').forEach((row) => {
        const status = row.getAttribute('data-payment-status') || '';
        if (status.toLowerCase() === 'unpaid') {
            row.classList.add('row-unpaid');
        }
    });
}

function preventPastAppointmentDates() {
    document.querySelectorAll('form').forEach((form) => {
        const dateInput = form.querySelector('[data-appointment-date-only]');
        const timeInput = form.querySelector('[data-appointment-time]');
        const dateTimeInput = form.querySelector('[data-appointment-date]');

        if (dateInput && timeInput) {
            const now = new Date();
            const minDate = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            dateInput.min = minDate;
            form.addEventListener('submit', (event) => {
                removeFieldError(dateInput);
                if (!dateInput.value || !timeInput.value) {
                    return;
                }

                const selectedDateTime = new Date(`${dateInput.value}T${timeInput.value}`);
                if (selectedDateTime < new Date()) {
                    event.preventDefault();
                    showFieldError(dateInput, 'Nuk mund te caktoni termin ne nje date ose ore te kaluar.');
                }
            });
        }

        if (dateTimeInput) {
            const now = new Date();
            const offset = now.getTimezoneOffset();
            const minDate = new Date(now.getTime() - offset * 60000).toISOString().slice(0, 16);
            dateTimeInput.min = minDate;
            form.addEventListener('submit', (event) => {
                if (dateTimeInput.value && dateTimeInput.value < minDate) {
                    event.preventDefault();
                    showFieldError(dateTimeInput, 'Nuk mund te caktoni termin ne nje date te kaluar.');
                }
            });
        }
    });
}

function showNextAppointmentModal() {
    const modalSource = document.querySelector('[data-next-appointment]');
    if (!modalSource) {
        return;
    }

    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal-card">
            <div class="modal-icon"><i class="fa-solid fa-bell"></i></div>
            <h3>Termini i radhes</h3>
            <p><strong>Pacienti:</strong> ${modalSource.dataset.patient}</p>
            <p><strong>Data:</strong> ${modalSource.dataset.datetime}</p>
            <p><strong>Arsyeja:</strong> ${modalSource.dataset.reason}</p>
            <button type="button" class="btn btn-primary" data-close-modal>Ne rregull</button>
        </div>
    `;
    document.body.appendChild(overlay);
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay || event.target.closest('[data-close-modal]')) {
            overlay.remove();
        }
    });
}

function showConfirmModal(message, onConfirm) {
    const existing = document.querySelector('.confirm-overlay');
    if (existing) {
        existing.remove();
    }

    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay confirm-overlay';
    overlay.innerHTML = `
        <div class="modal-card confirm-card">
            <div class="modal-icon danger-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h3>Konfirmo fshirjen</h3>
            <p>${message}</p>
            <div class="confirm-actions">
                <button type="button" class="btn btn-danger" data-confirm-yes>Po, fshije</button>
                <button type="button" class="btn btn-secondary" data-confirm-no>Anulo</button>
            </div>
        </div>
    `;

    document.body.appendChild(overlay);

    overlay.addEventListener('click', (event) => {
        if (event.target === overlay || event.target.closest('[data-confirm-no]')) {
            overlay.remove();
        }

        if (event.target.closest('[data-confirm-yes]')) {
            overlay.remove();
            onConfirm();
        }
    });
}

function generateMedicalRecordCode() {
    const input = document.querySelector('[data-record-code]');
    if (!input || input.value) {
        return;
    }

    const now = new Date();
    const timestamp = `${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}`;
    const randomPart = Math.random().toString(36).slice(2, 6).toUpperCase();
    input.value = `MR-${timestamp}-${randomPart}`;
}

function autoDismissAlerts() {
    document.querySelectorAll('.alert').forEach((alert) => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 250);
        }, 3500);
    });
}

function setupPortalGateway() {
    const stage = document.querySelector('[data-gateway-stage]');
    const selector = document.querySelector('[data-portal-selector]');
    const loginPanel = document.querySelector('[data-portal-login]');
    const roleInput = document.querySelector('[data-portal-role-input]');
    const title = document.querySelector('[data-portal-title]');
    const message = document.querySelector('[data-portal-message]');
    const selectorTitle = document.querySelector('[data-selector-title]');
    const form = document.querySelector('[data-portal-form]');
    const backButton = document.querySelector('[data-back-to-portals]');

    if (!selector || !loginPanel || !roleInput || !title || !message || !form || !stage) {
        return;
    }

    const defaultSelectorText = selectorTitle?.textContent || '';
    const roleDescriptions = {
        Admin: 'Miresevini ne hyrjen per Admin. Qasuni ne kontroll, raportim dhe menaxhim te plote.',
        Doktor: 'Miresevini ne hyrjen per Doktor. Hyni per te menaxhuar paciente, termine dhe kartela klinike.',
        Recepsionist: 'Miresevini ne hyrjen per Recepsionist. Vazhdoni me regjistrime, termine dhe pagesa ditore.',
    };

    const markActivePortal = (role) => {
        document.querySelectorAll('[data-portal-choice]').forEach((button) => {
            button.classList.toggle('is-active', (button.dataset.role || '') === role);
        });
    };

    const showLogin = (role, label) => {
        roleInput.value = role;
        title.textContent = label;
        message.textContent = roleDescriptions[role] || `Miresevini ne hyrjen per ${label}. Ju lutem identifikohuni per te vazhduar.`;
        if (selectorTitle) {
            selectorTitle.textContent = `Po hyni si ${label}.`;
        }
        stage.classList.add('is-login-active');
        selector.classList.add('is-hidden');
        loginPanel.classList.add('is-visible');
        markActivePortal(role);
        window.setTimeout(() => {
            form.querySelector('#username')?.focus();
        }, 260);
    };

    document.querySelectorAll('[data-portal-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            showLogin(button.dataset.role || '', button.dataset.label || '');
        });
    });

    backButton?.addEventListener('click', () => {
        stage.classList.remove('is-login-active');
        selector.classList.remove('is-hidden');
        loginPanel.classList.remove('is-visible');
        roleInput.value = '';
        if (selectorTitle) {
            selectorTitle.textContent = defaultSelectorText;
        }
        markActivePortal('');
        form.reset();
        form.querySelectorAll('.is-invalid').forEach((field) => removeFieldError(field));
    });

    if (roleInput.value) {
        markActivePortal(roleInput.value);
        stage.classList.add('is-login-active');
    }
}

function setupPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const wrapper = button.closest('.password-field');
            const input = wrapper?.querySelector('input');
            const icon = button.querySelector('i');
            if (!input || !icon) {
                return;
            }

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        });
    });
}

function setupStaffModal() {
    const modal = document.querySelector('[data-staff-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-staff-modal]');
    const closeButtons = document.querySelectorAll('[data-close-staff-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (modal.classList.contains('is-open')) {
        document.body.classList.add('modal-open');
    }
}

function setupPaymentsModal() {
    const modal = document.querySelector('[data-payments-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-payments-modal]');
    const closeButtons = document.querySelectorAll('[data-close-payments-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (modal.classList.contains('is-open')) {
        document.body.classList.add('modal-open');
    }
}

function setupLabModal() {
    const modal = document.querySelector('[data-lab-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-lab-modal]');
    const closeButtons = document.querySelectorAll('[data-close-lab-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (modal.classList.contains('is-open')) {
        document.body.classList.add('modal-open');
    }
}

function setupPrescriptionsModal() {
    const modal = document.querySelector('[data-prescriptions-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-prescriptions-modal]');
    const closeButtons = document.querySelectorAll('[data-close-prescriptions-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (modal.classList.contains('is-open')) {
        document.body.classList.add('modal-open');
    }
}

function setupRecordsModal() {
    const modal = document.querySelector('[data-records-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-records-modal]');
    const closeButtons = document.querySelectorAll('[data-close-records-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });
}

function setupAppointmentsModal() {
    const modal = document.querySelector('[data-appointments-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-appointments-modal]');
    const closeButtons = document.querySelectorAll('[data-close-appointments-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (modal.classList.contains('is-open')) {
        document.body.classList.add('modal-open');
    }
}

function setupPatientsModal() {
    const modal = document.querySelector('[data-patients-modal]');
    if (!modal) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-open-patients-modal]');
    const closeButtons = document.querySelectorAll('[data-close-patients-modal]');

    const openModal = () => {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        window.setTimeout(() => {
            modal.querySelector('input, select, textarea')?.focus();
        }, 40);
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', openModal);
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    attachFormValidation();
    attachConfirmActions();
    attachTableSearch();
    highlightUnpaidRows();
    preventPastAppointmentDates();
    generateMedicalRecordCode();
    autoDismissAlerts();
    setupPortalGateway();
    setupPasswordToggle();
    setupStaffModal();
    setupPaymentsModal();
    setupLabModal();
    setupPrescriptionsModal();
    setupRecordsModal();
    setupAppointmentsModal();
    setupPatientsModal();
});
