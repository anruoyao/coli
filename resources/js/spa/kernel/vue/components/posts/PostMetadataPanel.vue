<template>
    <div v-if="postData.license || hasShotMetadata" class="mt-3 space-y-2 text-par-s text-lab-sc">
        <div v-if="postData.license" class="flex flex-wrap items-center gap-2">
            <span class="rounded-full border border-brand-900/40 px-2 py-1 text-brand-900">{{ postData.license_label || postData.license }}</span>
            <span>{{ postData.license_description }}</span>
        </div>
        <details v-if="hasShotMetadata" class="rounded-lg border border-bord-pr px-3 py-2">
            <summary class="cursor-pointer text-lab-pr2">{{ $i18n.locale.startsWith('zh') ? '拍摄信息' : 'Shooting information' }}</summary>
            <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1">
                <template v-for="field in fields" :key="field.key">
                    <dt v-if="postData.shot_metadata?.[field.key]" class="text-lab-sc">{{ $i18n.locale.startsWith('zh') ? field.zh : field.label }}</dt>
                    <dd v-if="postData.shot_metadata?.[field.key]" class="text-right text-lab-pr2">{{ postData.shot_metadata[field.key] }}</dd>
                </template>
            </dl>
        </details>
    </div>
</template>

<script>
import { computed, defineComponent } from 'vue';

export default defineComponent({
    props: {
        postData: { type: Object, required: true }
    },
    setup(props) {
        const fields = [
            { key: 'camera', label: 'Camera', zh: '相机' },
            { key: 'lens', label: 'Lens', zh: '镜头' },
            { key: 'iso', label: 'ISO', zh: '感光度' },
            { key: 'aperture', label: 'Aperture', zh: '光圈' },
            { key: 'shutter', label: 'Shutter', zh: '快门速度' },
            { key: 'focal_length', label: 'Focal length', zh: '焦距' },
            { key: 'location', label: 'Location', zh: '拍摄地点' }
        ];

        return {
            fields,
            hasShotMetadata: computed(() => Object.values(props.postData.shot_metadata || {}).some(Boolean))
        };
    }
});
</script>
