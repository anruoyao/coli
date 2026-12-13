import '@thegw/liquidglass-vue/style.css';
import '../../css/design/account-public.css';
import { createApp, h, ref, shallowRef } from 'vue';
import {
    GlassAccordion, GlassButton, GlassCard, GlassInput, GlassSlideToConfirm, GlassToaster, toast,
} from '@thegw/liquidglass-vue';
import AccountAgeDialog from './AccountAgeDialog.vue';

const page = document.querySelector('[data-account-page]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const optics = { refraction: 0, dispersion: 0, cursorLight: false };
const inputs = new WeakMap();
const notices = new WeakSet();
let nextId = 0;

function mount(host, render) {
    const app = createApp({ render });
    app.config.idPrefix = `account-${++nextId}`;
    app.mount(host);
    return app;
}

function enhanceField(field) {
    const source = field.querySelector('.account-field-native input');
    const host = field.querySelector('[data-account-input]');
    if (!inputs.has(field)) {
        const model = ref(source.value);
        const showPassword = ref(false);
        const password = source.type === 'password';
        const label = field.querySelector('label').textContent.trim();
        const type = source.type === 'url' ? 'text' : source.type;

        mount(host, () => h(GlassInput, {
            class: 'w-full', label, name: source.name, required: source.required, size: 'lg', modelValue: model.value,
            type: showPassword.value ? 'text' : type, clearable: false, shake: false, blur: 0,
            optics, inputClass: 'account-glass-input',
            'onUpdate:modelValue': (value) => { model.value = value; },
        }, password ? {
            end: () => h('button', {
                class: 'account-password-toggle', type: 'button', 'aria-pressed': showPassword.value,
                onClick: () => { showPassword.value = !showPassword.value; },
            }, showPassword.value ? field.dataset.hidePassword : field.dataset.showPassword),
        } : {}));

        const control = host.querySelector('input.account-glass-input');
        if (!control) return;
        if (source.type === 'url') control.type = 'url';
        for (const name of ['autocomplete', 'maxlength', 'aria-describedby', 'inputmode']) {
            if (source.hasAttribute(name)) control.setAttribute(name, source.getAttribute(name));
        }
        inputs.set(field, control);
        if (source === document.activeElement) control.focus();
    }
    const control = inputs.get(field);
    source.disabled = true;
    field.classList.add('account-enhanced');
    if (field.querySelector('[data-account-error]')) control.setAttribute('aria-invalid', 'true');
    else control.removeAttribute('aria-invalid');
}

function enhanceForms(root) {
    root.querySelectorAll('[data-account-field]').forEach(enhanceField);
    for (const wrap of root.querySelectorAll('.account-submit')) {
        const host = wrap.querySelector('[data-account-button]');
        const label = wrap.querySelector('.account-button-native').textContent.trim();
        if (host.__accountLabel) {
            host.__accountLabel.value = label;
            continue;
        }
        const text = ref(label);
        mount(host, () => h(GlassButton, {
            class: 'account-button account-button-primary', type: 'submit', size: 'lg',
            pull: false, swell: false, live: false,
        }, () => text.value));
        host.__accountLabel = text;
    }
    for (const notice of root.querySelectorAll('[data-account-toast]')) {
        if (!notices.has(notice)) {
            notices.add(notice);
            toast.success({ title: notice.dataset.accountToast });
        }
    }
}

function enhanceAgeGate() {
    const fallback = page.querySelector('[data-age-fallback]');
    if (!fallback) return;
    const form = fallback.querySelector('form');
    const decline = form.querySelector('a');
    const details = {
        action: form.action, token: form.elements._token.value, redirect: form.elements.redirect.value,
        title: fallback.querySelector('h1').textContent, description: fallback.querySelector('header p').textContent,
        confirm: form.querySelector('label span').textContent, error: form.querySelector('[role="alert"]')?.textContent,
        declineUrl: decline.href, decline: decline.textContent, continue: form.querySelector('button').textContent,
        theme: document.documentElement.dataset.theme,
        color: getComputedStyle(page).getPropertyValue('--ds-brand-solid').trim(),
    };
    mount(page.querySelector('[data-account-age]'), () => h(AccountAgeDialog, { details }));
    fallback.hidden = true;
}

function enhanceDmca() {
    const form = page.querySelector('[data-account-dmca]');
    if (!form) return;
    const accordion = page.querySelector('[data-account-accordion]');
    const items = Array.from(accordion.querySelectorAll('details'), (item) => ({
        value: item.dataset.step, title: item.querySelector('summary').textContent, content: item.querySelector('p').textContent,
    }));
    const open = ref([items[0].value]);
    mount(accordion, () => h(GlassAccordion, {
        items, modelValue: open.value, 'onUpdate:modelValue': (value) => { open.value = value; },
        variant: 'tiles', bounce: false, blur: 0, optics,
    }));

    const slide = form.querySelector('[data-account-slide]');
    const slider = shallowRef(null);
    const confirming = ref(false);
    const pending = ref(false);
    const submitButton = form.querySelector('[data-confirm-button]');
    form.addEventListener('submit', (event) => {
        if (pending.value || (!confirming.value && (event.submitter !== submitButton || !submitButton.closest('details').open))) {
            event.preventDefault();
            return;
        }
        pending.value = true;
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            pending.value = false;
            slider.value?.reset();
        }
    });
    mount(slide, () => h(GlassSlideToConfirm, {
        ref: slider, class: 'account-confirm-slide', label: slide.dataset.label, pendingLabel: slide.dataset.pending,
        successLabel: slide.dataset.pending, errorLabel: slide.dataset.error, size: 'lg', hint: false, shimmer: false, fill: false, disabled: pending.value,
        onConfirm: () => {
            if (pending.value || !form.reportValidity()) throw new Error('The form is not ready to submit.');
            confirming.value = true;
            try {
                form.requestSubmit();
            } finally {
                confirming.value = false;
            }
        },
    }));
}

if (page) {
    const material = page.querySelector('[data-account-card]');
    if (material && !reduceMotion.matches) {
        mount(material, () => h(GlassCard, {
            class: 'account-card-glass', material: 'clear', live: false, swell: false, blur: 14,
            optics: { ...optics, refraction: 0.6, borderAlpha: 0.18 },
        }));
    }
    const toastHost = page.appendChild(document.createElement('div'));
    mount(toastHost, () => h(GlassToaster, { side: 'top', align: 'end', offset: 18, gather: false, maxVisible: 1 }));
    enhanceAgeGate();
    enhanceDmca();

    function initializeLiveForms() {
        enhanceForms(page);
        window.Livewire?.hook('morphed', ({ el }) => {
            if (!page.contains(el)) return;
            const password = el.querySelector('input[autocomplete="current-password"].account-glass-input');
            enhanceForms(el);
            const invalid = el.querySelector('.account-glass-input[aria-invalid="true"]');
            if (invalid) invalid.focus();
            else if (!password) el.querySelector('input[autocomplete="current-password"].account-glass-input')?.focus();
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
    if (page.querySelector('[data-account-live-form]')) {
        // Capture browser autofill and pending edits before Livewire handles the existing submit directive.
        page.addEventListener('submit', (event) => {
            if (!event.target.matches('[data-account-live-form]')) return;
            const owner = event.target.closest('[wire\\:id]');
            const wire = owner && window.Livewire?.find(owner.getAttribute('wire:id'));
            for (const field of event.target.querySelectorAll('[data-account-field]')) {
                const control = inputs.get(field);
                if (control) wire?.$set(control.name, control.value.trim(), false);
            }
        }, true);
        if (window.Livewire?.find(page.querySelector('[wire\\:id]')?.getAttribute('wire:id'))) initializeLiveForms();
        else document.addEventListener('livewire:initialized', initializeLiveForms, { once: true });
    } else {
        enhanceForms(page);
    }
}
