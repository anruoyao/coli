import { createApp, h, ref, shallowRef, nextTick } from 'vue';
import {
    GlassAccordion, GlassBadge, GlassButton, GlassCard, GlassDialog, GlassInput,
    GlassSelect, GlassSwitch, GlassTabs, GlassToaster, createToaster,
} from '@thegw/liquidglass-vue';

const cssToken = name => getComputedStyle(document.body).getPropertyValue(name).trim();

let islandId = 0;

function mount(element, render) {
    const app = createApp({ render });
    app.config.idPrefix = `admin-glass-${++islandId}`;
    app.mount(element);
}

function enhanceButton(element) {
    const button = element.querySelector('button');
    const props = Object.fromEntries([...button.attributes].map(({ name, value }) => [name, value]));
    const label = button.textContent.trim();
    mount(element, () => h(GlassButton, { ...props, pull: false, swell: false, disabled: button.disabled }, () => label));
}

function enhanceField(element) {
    const field = element.querySelector('input, select');
    const label = element.querySelector('label').textContent.trim();
    const model = ref(field.value);
    const props = {
        'onUpdate:modelValue': value => { model.value = value; },
        name: field.name,
        required: field.required,
        label,
    };
    const isSelect = field instanceof HTMLSelectElement;
    if (isSelect) {
        props.options = [...field.options].map(option => ({ value: option.value, label: option.label, disabled: option.disabled }));
    } else {
        props.type = field.type;
        props.placeholder = field.placeholder;
        props.inputClass = 'admin-ops-input';
        props.shake = false;
    }
    mount(element, () => h(isSelect ? GlassSelect : GlassInput, { ...props, modelValue: model.value }));
    if (!isSelect && field.maxLength >= 0) element.querySelector('input').maxLength = field.maxLength;
}

function enhanceTheme(element) {
    const input = element.elements.theme;
    const dark = input.value === 'light';
    element.querySelector('button').hidden = true;
    const host = element.appendChild(document.createElement('div'));
    mount(host, () => h(GlassSwitch, {
        label: 'Dark mode', modelValue: dark, theme: dark ? 'dark' : 'light',
        color: cssToken('--ds-brand-solid'), refraction: 0, knobBounce: 0,
        'onUpdate:modelValue': () => element.requestSubmit(),
    }));
}

function enhanceRange(element) {
    const links = [...element.querySelectorAll('a')];
    const options = links.map(link => ({ value: link.href, label: link.textContent.trim() }));
    const current = links.find(link => link.hasAttribute('aria-current'));
    mount(element, () => h(GlassTabs, {
        class: 'admin-segments', label: element.getAttribute('aria-label'), size: 'lg',
        modelValue: current.href, options,
        highlightClassName: 'admin-segment-highlight',
        'onUpdate:modelValue': url => { if (url && url !== current.href) window.location.assign(url); },
    }));
}

function enhanceHero(element) {
    const content = element.innerHTML;
    mount(element, () => h(GlassCard, {
        class: 'admin-monitor-card', material: 'clear', live: false, swell: false, blur: 14,
        optics: { refraction: 1, dispersion: 0.12, cursorLight: false, borderAlpha: 0.18 },
    }, () => h('div', { innerHTML: content })));
    element.classList.add('admin-hero-enhanced');
}

function enhanceBadge(element) {
    const text = element.textContent.trim();
    const tone = element.dataset.tone;
    mount(element, () => h(GlassBadge, { text, speed: 0, dotColor: cssToken(`--ds-${tone || 'brand'}`) }));
}

function enhanceShortcuts(dialog) {
    const open = ref(false);
    const trigger = shallowRef(null);
    const title = dialog.querySelector('h2').textContent;
    const details = dialog.querySelector('dl').innerHTML;
    const host = document.createElement('div');
    dialog.after(host);
    const restoreFocus = () => {
        open.value = false;
        nextTick(() => trigger.value?.focus());
    };
    mount(host, () => h(GlassDialog, {
        title, modelValue: open.value, 'onUpdate:modelValue': value => { if (!value) restoreFocus(); },
    }, {
        default: () => h('dl', { class: 'admin-shortcut-content grid grid-cols-2 gap-3', innerHTML: details }),
        actions: () => h(GlassButton, { class: 'admin-ops-button', onClick: restoreFocus, pull: false, swell: false }, () => 'Close'),
    }));
    dialog.addEventListener('admin:open-shortcuts', event => {
        event.preventDefault();
        trigger.value = document.activeElement;
        open.value = true;
    });
}

function enhanceAccordion(element) {
    const title = element.querySelector('summary').textContent.trim();
    const content = element.querySelector('.admin-table-scroll').outerHTML;
    mount(element, () => h(GlassAccordion, {
        variant: 'tiles', bounce: false, items: [{ value: 'daily', title, content: '' }],
    }, { daily: () => h('div', { innerHTML: content }) }));
}

function enhanceNotice(element) {
    const host = document.createElement('div');
    element.after(host);
    const toaster = createToaster();
    mount(host, () => h(GlassToaster, { toaster, side: 'top', align: 'end', offset: 80, gather: false, maxVisible: 1 }));
    toaster.success({ title: element.textContent.trim() });
    element.removeAttribute('role');
}

export function enhanceGlass() {
    const controls = {
        button: enhanceButton, field: enhanceField, theme: enhanceTheme, range: enhanceRange,
        hero: enhanceHero, badge: enhanceBadge, accordion: enhanceAccordion, notice: enhanceNotice,
    };
    for (const element of document.querySelectorAll('[data-admin-glass]')) {
        controls[element.dataset.adminGlass](element);
    }
    enhanceShortcuts(document.querySelector('[data-admin-shortcut-dialog]'));
}
