<script setup>
import { Menu, MenuButton, MenuItems, MenuItem } from '@headlessui/vue';
import DsButton from './DsButton.vue';

defineProps({
    label: { type: String, required: true },
    items: { type: Array, default: () => [] },
    align: { type: String, default: 'start', validator: value => ['start', 'end'].includes(value) },
    variant: { type: String, default: 'secondary' },
    disabled: Boolean
});
const emit = defineEmits(['select']);
</script>

<template>
    <Menu v-slot="{ open }" as="div" class="ds-dropdown">
        <MenuButton as="template" :disabled="disabled">
            <DsButton :variant="variant" :disabled="disabled" :aria-label="label">
                <slot name="trigger" :open="open">{{ label }}</slot>
            </DsButton>
        </MenuButton>
        <MenuItems class="ds-dropdown-menu" :class="{ 'ds-dropdown-menu--end': align === 'end' }">
            <MenuItem v-for="item in items" :key="item.value" v-slot="{ active }" as="template" :disabled="disabled || item.disabled">
                <button
                    type="button"
                    class="ds-menu-item"
                    :class="{ 'ds-menu-item--active': active, 'ds-menu-item--danger': item.danger }"
                    :disabled="disabled || item.disabled"
                    @click="emit('select', item)"
                >
                    <slot name="item" :item="item">{{ item.label }}</slot>
                </button>
            </MenuItem>
        </MenuItems>
    </Menu>
</template>
