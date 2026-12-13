<script setup>
defineProps({ label: String, options: Array });
const selected = defineModel();

function move(event, index) {
    const buttons = event.currentTarget.parentElement.querySelectorAll('button:not(:disabled)');
    const button = buttons[(index + buttons.length) % buttons.length];
    button.focus();
    button.click();
}
</script>

<template>
    <div role="tablist" :aria-label="label" class="ios-tabs">
        <button v-for="(option, index) in options" :key="option.value" type="button" role="tab"
            :aria-selected="selected === option.value" :tabindex="selected === option.value ? 0 : -1"
            :class="{ 'ios-tab-selection': selected === option.value }" @click="selected = option.value"
            @keydown.left.prevent="move($event, index - 1)" @keydown.right.prevent="move($event, index + 1)"
            @keydown.home.prevent="move($event, 0)" @keydown.end.prevent="move($event, -1)">
            <slot name="icon" :option="option" />{{ option.label }}
        </button>
    </div>
</template>

<style scoped>
.ios-tabs { display: flex; padding: 4px; overflow-x: auto; }
button { display: inline-flex; align-items: center; justify-content: center; white-space: nowrap; flex-shrink: 0; }
</style>
