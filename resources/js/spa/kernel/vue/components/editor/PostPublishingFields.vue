<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassDateReel } from '@glass/glass-date-reel.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({ postData: { type: Object, required: true }, disabled: Boolean });
const { locale } = useI18n();
const zh = computed(() => locale.value.startsWith('zh'));
const scheduleLabel = computed(() => zh.value ? '定时发布' : 'Schedule publication');
const fields = [
    ['camera', '相机', 'Camera'], ['lens', '镜头', 'Lens'], ['iso', '感光度', 'ISO'],
    ['aperture', '光圈', 'Aperture'], ['shutter', '快门速度', 'Shutter'],
    ['focal_length', '焦距', 'Focal length'], ['location', '拍摄地点', 'Location']
];
watch(() => props.postData.shot_metadata, value => {
    if (!value) props.postData.shot_metadata = {};
}, { immediate: true });

function localTime(date) {
    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
}
const scheduledAt = computed({
    get: () => props.postData.scheduled_at?.slice(0, 16) || null,
    set: value => { props.postData.scheduled_at = value || null; }
});
const scheduleEnabled = computed({
    get: () => Boolean(scheduledAt.value),
    set: enabled => {
        const date = new Date(Date.now() + 3600000);
        date.setMinutes(0, 0, 0);
        scheduledAt.value = enabled ? localTime(date) : null;
    }
});
const reelHost = ref(null);
let reelIsland;
function updateReel() {
    if (!scheduleEnabled.value) return;
    const min = localTime(new Date());
    const pickerProps = {
        value: scheduledAt.value,
        mode: 'datetime',
        hourCycle: 24,
        intro: false,
        locale: locale.value,
        min,
        disabled: props.disabled,
        'aria-label': scheduleLabel.value,
        className: 'ios-editor-date-reel',
        onValueChange: value => { scheduledAt.value = value; },
    };
    if (reelIsland) reelIsland.update(pickerProps);
    else reelIsland = mountGlassIsland(reelHost.value, GlassDateReel, pickerProps);
}
onMounted(updateReel);
watch(() => [scheduleEnabled.value, scheduledAt.value, props.disabled, locale.value], updateReel, { flush: 'post' });
watch(scheduleEnabled, enabled => {
    if (!enabled) {
        reelIsland?.unmount();
        reelIsland = null;
    }
});
onBeforeUnmount(() => reelIsland?.unmount());
</script>

<template>
    <section class="ios-editor-publishing">
        <div class="ios-editor-schedule">
            <label class="flex min-h-11 items-center gap-2">
                <input type="checkbox" v-model="scheduleEnabled" :disabled="disabled">
                {{ scheduleLabel }}
            </label>
            <div v-show="scheduleEnabled" ref="reelHost" class="ios-editor-date-reel-host"></div>
        </div>
        <label class="ios-editor-field">
            {{ zh ? '授权许可' : 'License' }}
            <select :value="postData.license || ''" :disabled="disabled" @change="postData.license = $event.target.value || null">
                <option value="">{{ zh ? '保留所有权利' : 'All rights reserved' }}</option>
                <option value="cc_by">CC BY</option>
                <option value="cc_by_nc">CC BY-NC</option>
            </select>
        </label>
        <details class="ios-editor-metadata">
            <summary>{{ zh ? '拍摄信息' : 'Shooting information' }}</summary>
            <div class="ios-editor-metadata-grid">
                <label v-for="[key, chinese, english] in fields" :key="key" class="ios-editor-field">
                    {{ zh ? chinese : english }}
                    <input type="text" v-model="postData.shot_metadata[key]" :disabled="disabled">
                </label>
            </div>
        </details>
    </section>
</template>
