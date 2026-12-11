<script setup>
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { useTheme } from '@/kernel/services/theme/index.js';
import { DsCard, DsSelect } from '@/kernel/vue/components/design/index.js';
import Toolbar from '@M/components/layout/Toolbar.vue';

const { preference, setTheme } = useTheme();
function switchTheme(value) {
    const uiTheme = setTheme(value);
    colibriAPI().userSettings().with({
        theme: uiTheme
    }).putTo('account/theme/update').then(() => {
        window.location.reload();
    });
}
</script>

<template>
    <Toolbar @close="$router.back()" :title="$t('settings.theme_settings')" />
    <div class="ds-scope ds-theme-settings ds-stack">
        <p class="ds-muted">{{ $t('settings.forms.theme.page_desc') }}</p>
        <DsCard>
            <DsSelect
                :model-value="preference"
                :aria-label="$t('settings.theme_settings')"
                :options="[
                    { value: 'light', label: $t('settings.forms.theme.light') },
                    { value: 'dark', label: $t('settings.forms.theme.dark') },
                    { value: 'system', label: $t('settings.forms.theme.system') }
                ]"
                @update:model-value="switchTheme"
            />
        </DsCard>
    </div>
</template>
