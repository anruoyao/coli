<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { GlassButton, GlassCheckbox, GlassDialog } from '@thegw/liquidglass-vue';

const props = defineProps({ details: { type: Object, required: true } });
const checked = ref(false);
const submitting = ref(false);

function restore(event) {
    if (event.persisted) submitting.value = false;
}

function dismiss(open) {
    if (!open && !submitting.value) window.location.assign(props.details.declineUrl);
}

onMounted(() => window.addEventListener('pageshow', restore));
onUnmounted(() => window.removeEventListener('pageshow', restore));

function submit(event) {
    if (!checked.value || submitting.value) {
        event.preventDefault();
        return;
    }
    submitting.value = true;
}
</script>

<template>
    <GlassDialog :model-value="true" :title="props.details.title" :description="props.details.description" @update:model-value="dismiss"
        :dim=".45" :blur="0" :optics="{ refraction: 0, dispersion: 0, cursorLight: false }">
        <form class="account-form account-age-form" method="POST" :action="props.details.action" @submit="submit">
            <input type="hidden" name="_token" :value="props.details.token">
            <input type="hidden" name="redirect" :value="props.details.redirect">
            <input type="hidden" name="confirm" value="1" :disabled="!checked">
            <GlassCheckbox v-model="checked" class="account-glass-check" :label="props.details.confirm" :theme="props.details.theme"
                :color="props.details.color" required :disabled="submitting" size="lg" :swell="1" />
            <p v-if="props.details.error" class="account-error" role="alert">{{ props.details.error }}</p>
            <div class="account-actions">
                <a class="account-button" :href="props.details.declineUrl">{{ props.details.decline }}</a>
                <GlassButton class="account-button account-button-primary" type="submit" material="tinted" :pull="false" :swell="false"
                    :live="false" :disabled="!checked || submitting">{{ props.details.continue }}</GlassButton>
            </div>
        </form>
        <template #actions><span hidden></span></template>
    </GlassDialog>
</template>
