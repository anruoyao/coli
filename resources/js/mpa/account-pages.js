import '../../css/design/account-public.css';
import { GlassSlideToConfirm } from '@glass/glass-slide-to-confirm.tsx';
import { mountGlassIsland, mountGlassSurface } from '@/kernel/services/liquid-glass/islands.js';
import { installGlassToaster, toast } from '@/kernel/services/liquid-glass/toast.js';

const page = document.querySelector('[data-account-page]');
const notices = new WeakSet();
const buttonMaterial = { material: 'tinted', pull: false };

function enhancePassword(field) {
    const host = field.querySelector('[data-account-password-tools]');
    const input = field.querySelector('input');
    if (!host || !input) return;

    let toggle = host.querySelector('button');
    if (!toggle) {
        toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'account-password-toggle';
        toggle.append(document.createElement('span'));
        host.append(toggle);
        toggle.addEventListener('click', () => {
            const input = field.querySelector('input');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            enhancePassword(field);
        });
        mountGlassSurface(toggle, buttonMaterial);
    }
    const revealed = input.type === 'text';
    toggle.setAttribute('aria-controls', input.id);
    toggle.setAttribute('aria-pressed', String(revealed));
    toggle.querySelector('span').textContent = revealed ? field.dataset.hidePassword : field.dataset.showPassword;
}

function enhanceForms(root) {
    root.querySelectorAll('[data-account-field][data-show-password]').forEach(enhancePassword);
    root.querySelectorAll('[data-account-button], .account-button:not(.account-button-link):not(:has([data-account-button]))')
        .forEach(button => mountGlassSurface(button, buttonMaterial));
    for (const notice of root.querySelectorAll('[data-account-toast]')) {
        if (notices.has(notice)) continue;
        notices.add(notice);
        toast.success({ title: notice.dataset.accountToast });
    }
}

function enhanceDmca() {
    const form = page.querySelector('[data-account-dmca]');
    if (!form) return;
    const host = form.querySelector('[data-account-slide]');
    const submitButton = form.querySelector('[data-confirm-button]');
    let confirming = false;
    let pending = false;
    let island;

    form.addEventListener('submit', event => {
        if (pending || (!confirming && (event.submitter !== submitButton || !submitButton.closest('details').open))) {
            event.preventDefault();
            return;
        }
        pending = true;
    });

    function installSlider() {
        island = mountGlassIsland(host, GlassSlideToConfirm, {
            className: 'account-confirm-slide', children: host.dataset.label, pendingLabel: host.dataset.pending,
            successLabel: host.dataset.pending, errorLabel: host.dataset.error,
            size: 'lg', hint: false, shimmer: false, fill: false, mirror: false,
            onConfirm: () => {
                if (pending || !form.reportValidity()) throw new Error('The form is not ready to submit.');
                confirming = true;
                try {
                    form.requestSubmit();
                } finally {
                    confirming = false;
                }
            },
        });
    }

    installSlider();
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        pending = false;
        island.unmount();
        installSlider();
    });
}

function bindLivewire() {
    window.Livewire?.hook('morphed', ({ el }) => {
        if (!page.contains(el)) return;
        enhanceForms(el);
        const invalid = el.querySelector('[data-account-field] input[aria-invalid="true"]');
        if (invalid) invalid.focus();
        else if (lastSubmittedForm?.contains(document.activeElement) || document.activeElement === document.body) {
            el.querySelector('input[autocomplete="current-password"]')?.focus();
        }
    });
    window.Livewire?.hook('effect', ({ component, effects }) => {
        const message = component.el.querySelector('[data-account-success]')?.dataset.accountSuccess;
        if (!message || !effects.redirect) return;
        try {
            sessionStorage.setItem('account-success', message);
        } catch {
            toast.success({ title: message });
        }
    });
}

let lastSubmittedForm;
if (page) {
    installGlassToaster({ offset: 18, maxVisible: 1 });
    enhanceForms(page);
    enhanceDmca();
    if (page.querySelector('[data-account-live-form]')) {
        // Preserve the actual wire:model inputs (including autofill). Synchronize their
        // final values before Livewire handles the existing submit directive.
        page.addEventListener('submit', event => {
            if (!event.target.matches('[data-account-live-form]')) return;
            lastSubmittedForm = event.target;
            const owner = event.target.closest('[wire\\:id]');
            const wire = owner && window.Livewire?.find(owner.getAttribute('wire:id'));
            for (const input of event.target.querySelectorAll('[data-account-field] input[name]')) {
                wire?.$set(input.name, input.value, false);
            }
        }, true);
        if (window.Livewire?.find(page.querySelector('[wire\\:id]')?.getAttribute('wire:id'))) bindLivewire();
        else document.addEventListener('livewire:initialized', bindLivewire, { once: true });
    }
}
