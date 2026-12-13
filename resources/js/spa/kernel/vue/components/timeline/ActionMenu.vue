<script setup>
import { nextTick, ref } from 'vue';
import { MenuTrigger } from '@ui-sdk/vue/menu';
import { GlassMenu, GlassMenuContent, GlassMenuItem } from '@thegw/liquidglass-vue';

defineProps({ label: String, icon: String, items: Array });
defineEmits(['select']);
const open = ref(false);
const trigger = ref(null);
function close() {
    open.value = false;
    nextTick(() => {
        if (document.activeElement === document.body) trigger.value?.focus({ preventScroll: true });
    });
}
</script>

<template>
    <GlassMenu v-if="open" :open="true" mode="dropdown" tempo="quick"
        @update:open="!$event && close()" @action="$emit('select', $event)">
        <MenuTrigger class="ios-icon-button" :aria-label="label"><SvgIcon :name="icon" classes="size-5" /></MenuTrigger>
        <Teleport to="body">
            <GlassMenuContent align="end" :aria-label="label">
                <GlassMenuItem v-for="item in items" :key="item.value" :value="item.value" :disabled="item.disabled"
                    :data-destructive="item.destructive || undefined">{{ item.label }}</GlassMenuItem>
            </GlassMenuContent>
        </Teleport>
    </GlassMenu>
    <button v-else ref="trigger" type="button" class="ios-icon-button" :aria-label="label" aria-haspopup="menu" aria-expanded="false"
        @click="open = true" @keydown.down.prevent="open = true">
        <SvgIcon :name="icon" classes="size-5" />
    </button>
</template>
