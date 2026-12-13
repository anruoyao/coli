<template>
    <section class="ios-editor-publishing">
        <label class="ios-editor-field">
            <span>License</span>
            <GlassSelect v-model="license" :disabled="disabled" :label="'License'" :options="licenseOptions" />
        </label>
        <div class="ios-editor-schedule">
            <GlassSwitch v-model="scheduleEnabled" :disabled="disabled" :label="scheduleLabel" />
            <GlassDateReel
                v-if="scheduleEnabled"
                v-model="scheduledAt"
                mode="datetime"
                :intro="false"
                :locale="$i18n.locale"
                :min="minimumSchedule"
                :disabled="disabled"
                :label="scheduleLabel"
                class="ios-editor-date-reel"
            />
        </div>
        <GlassAccordion v-model="openSections" variant="tiles" :items="metadataSections" class="ios-editor-metadata">
            <template #metadata>
                <div class="ios-editor-metadata-grid">
                    <GlassInput
                        v-for="field in fields"
                        :key="field.key"
                        v-model="postData.shot_metadata[field.key]"
                        :disabled="disabled"
                        :label="field.label"
                        type="text"
                    />
                </div>
            </template>
        </GlassAccordion>
    </section>
</template>

<script>
import { computed, defineComponent, ref, watch } from 'vue';
import { GlassAccordion, GlassDateReel, GlassInput, GlassSelect, GlassSwitch } from '@thegw/liquidglass-vue';

export default defineComponent({
    props: {
        postData: { type: Object, required: true },
        disabled: { type: Boolean, default: false }
    },
    setup(props) {
        const fields = [
            { key: 'camera', label: 'Camera' },
            { key: 'lens', label: 'Lens' },
            { key: 'iso', label: 'ISO' },
            { key: 'aperture', label: 'Aperture' },
            { key: 'shutter', label: 'Shutter' },
            { key: 'focal_length', label: 'Focal length' },
            { key: 'location', label: 'Location' }
        ];
        const licenseOptions = [
            { value: '', label: 'All rights reserved' },
            { value: 'cc_by', label: 'CC BY' },
            { value: 'cc_by_nc', label: 'CC BY-NC' }
        ];
        const metadataSections = [{ value: 'metadata', title: 'Shooting information', content: '' }];
        const openSections = ref([]);

        const ensureMetadata = post => {
            if (post && !post.shot_metadata) post.shot_metadata = {};
        };
        ensureMetadata(props.postData);
        watch(() => props.postData, ensureMetadata, { deep: true });

        const license = computed({
            get: () => props.postData.license || '',
            set: value => { props.postData.license = value || null; }
        });
        const scheduledAt = computed({
            get: () => props.postData.scheduled_at ? String(props.postData.scheduled_at).slice(0, 16) : '',
            set: value => { props.postData.scheduled_at = value || null; }
        });
        const scheduleEnabled = computed({
            get: () => Boolean(props.postData.scheduled_at),
            set: enabled => {
                if (!enabled) {
                    props.postData.scheduled_at = null;
                    return;
                }
                if (!props.postData.scheduled_at) {
                    const date = new Date(Date.now() + 60 * 60 * 1000);
                    date.setMinutes(0, 0, 0);
                    const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
                    props.postData.scheduled_at = localDate.toISOString().slice(0, 16);
                }
            }
        });
        const minimumSchedule = computed(() => {
            const now = new Date(Date.now() - new Date().getTimezoneOffset() * 60000);
            return now.toISOString().slice(0, 16);
        });
        const scheduleLabel = document.documentElement.lang.startsWith('zh') ? '定时发布' : 'Schedule publication';

        return { fields, licenseOptions, metadataSections, openSections, license, scheduledAt, scheduleEnabled, minimumSchedule, scheduleLabel };
    },
    components: { GlassAccordion, GlassDateReel, GlassInput, GlassSelect, GlassSwitch }
});
</script>
