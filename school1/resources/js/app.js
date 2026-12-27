
const activeTriggers = new WeakMap();

function openDialog(dialog, trigger) {
    if (!(dialog instanceof HTMLDialogElement) || dialog.open) return false;
    if (trigger) activeTriggers.set(dialog, trigger);
    dialog.showModal();
    return true;
}

document.querySelectorAll('[data-open-dialog]').forEach(trigger => {
    trigger.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const dialog = document.getElementById(trigger.dataset.openDialog);
        if (openDialog(dialog, trigger)) event.preventDefault();
    });
});

document.querySelectorAll('[data-close-dialog]').forEach(trigger => {
    trigger.addEventListener('click', event => {
        const dialog = trigger.closest('dialog');
        if (!dialog?.open) return;
        event.preventDefault();
        dialog.close();
    });
});

document.querySelectorAll('dialog').forEach(dialog => {
    dialog.addEventListener('close', () => activeTriggers.get(dialog)?.focus());
});

document.querySelectorAll('dialog[data-show-dialog]').forEach(dialog => {
    dialog.removeAttribute('open');
    openDialog(dialog, document.querySelector('[data-open-dialog="' + dialog.id + '"]'));
    dialog.querySelector('[aria-invalid="true"]')?.focus();
});

const mobile = document.getElementById('mobile-navigation');
matchMedia('(min-width: 1031px)').addEventListener('change', event => {
    if (event.matches && mobile?.open) mobile.close();
});

const confirmation = document.getElementById('confirmation');
const confirmed = new WeakSet();
let pending = null;

document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return;

    if (form.dataset.confirm && confirmation?.showModal && !confirmed.has(form)) {
        event.preventDefault();
        pending = {form, submitter: event.submitter};
        confirmation.querySelector('#confirmation-message').textContent = form.dataset.confirm;
        confirmation.returnValue = 'cancel';
        openDialog(confirmation, event.submitter);
        return;
    }
    confirmed.delete(form);

    if (form.getAttribute('aria-busy') === 'true') {
        event.preventDefault();
        return;
    }
    form.setAttribute('aria-busy', 'true');
    event.submitter?.classList.add('is-pending');
});

confirmation?.addEventListener('close', () => {
    const decision = pending;
    pending = null;
    if (confirmation.returnValue === 'confirm' && decision) {
        confirmed.add(decision.form);
        decision.form.requestSubmit(decision.submitter ?? undefined);
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
    document.querySelectorAll('.is-pending').forEach(button => button.classList.remove('is-pending'));
});

document.querySelector('[data-error-summary]')?.focus();

document.querySelectorAll('[data-assignment-builder]').forEach(builder => {
    const list = builder.querySelector('[data-assignment-list]');
    const template = builder.querySelector('template');
    const add = builder.querySelector('[data-add-assignment]');

    const sync = () => {
        const rows = list.querySelectorAll('[data-assignment-row]');
        rows.forEach((row, index) => {
            row.querySelectorAll('select').forEach(select => {
                const field = select.dataset.assignmentField;
                const id = 'assignment-' + field + '-' + index;
                select.id = id;
                row.querySelector('[data-label-for="' + field + '"]').htmlFor = id;
            });
            row.querySelector('[data-remove-assignment]').disabled = rows.length === 1;
        });
    };

    add.addEventListener('click', () => {
        list.append(template.content.cloneNode(true));
        sync();
        list.lastElementChild?.querySelector('select')?.focus();
    });
    list.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-assignment]');
        if (!remove || remove.disabled) return;
        const row = remove.closest('[data-assignment-row]');
        const next = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        sync();
        (next?.querySelector('select') ?? add).focus();
    });
    sync();
});
