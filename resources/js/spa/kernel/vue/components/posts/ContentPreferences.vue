<script setup>
import { onMounted, ref } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { DsButton } from '@/kernel/vue/components/design/index.js';

const showSensitive = ref(null);
const pending = ref(false);
const failed = ref(false);

async function load() {
    pending.value = true;
    failed.value = false;
    try {
        const response = await colibriAPI().userSettings().getFrom('content/preferences');
        showSensitive.value = response.data.data.show_sensitive_content;
    } catch {
        failed.value = true;
    } finally {
        pending.value = false;
    }
}

async function save(event) {
    pending.value = true;
    failed.value = false;
    try {
        const { data } = await colibriAPI().userSettings().with({
            show_sensitive_content: event.target.checked
        }).putTo('content/preferences');
        showSensitive.value = data.data.show_sensitive_content;
        toastSuccess(__t('toast.forms.changes_saved'));
    } catch {
        event.target.checked = showSensitive.value;
        failed.value = true;
    } finally {
        pending.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="grid gap-3 p-4 text-par-m text-lab-pr">
        <p>{{ $t('compliance.preferences_description') }}</p>
        <label v-if="showSensitive !== null" class="flex items-center gap-2">
            <input type="checkbox" role="switch" :checked="showSensitive" :disabled="pending" @change="save">
            {{ $t('compliance.show_sensitive') }}
        </label>
        <p v-else-if="pending" role="status">{{ $t('labels.loading') }}</p>
        <p v-if="failed" role="alert">{{ $t('compliance.preferences_error') }}</p>
        <DsButton v-if="failed && showSensitive === null" @click="load">{{ $t('compliance.retry') }}</DsButton>
    </div>
</template>
