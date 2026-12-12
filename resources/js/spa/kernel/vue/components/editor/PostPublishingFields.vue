<template>
    <section class="mt-4 space-y-3 rounded-xl border border-bord-pr p-3">
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="text-par-s text-lab-sc">
                <span class="mb-1 block text-lab-pr2">License</span>
                <select v-model="postData.license" :disabled="disabled" class="w-full rounded-lg border border-bord-pr bg-transparent px-3 py-2">
                    <option :value="null">All rights reserved</option>
                    <option value="cc_by">CC BY</option>
                    <option value="cc_by_nc">CC BY-NC</option>
                </select>
            </label>
            <label class="text-par-s text-lab-sc">
                <span class="mb-1 block text-lab-pr2">Schedule publication</span>
                <input v-model="scheduledAt" :disabled="disabled" type="datetime-local" class="w-full rounded-lg border border-bord-pr bg-transparent px-3 py-2" />
            </label>
        </div>
        <details>
            <summary class="cursor-pointer text-par-s text-lab-pr2">Shooting information</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label v-for="field in fields" :key="field.key" class="text-par-s text-lab-sc">
                    <span class="mb-1 block">{{ field.label }}</span>
                    <input v-model="postData.shot_metadata[field.key]" :disabled="disabled" type="text" class="w-full rounded-lg border border-bord-pr bg-transparent px-3 py-2" />
                </label>
            </div>
        </details>
    </section>
</template>

<script>
import { computed, defineComponent, watch } from 'vue';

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

        const ensureMetadata = (post) => {
            if (post && ! post.shot_metadata) post.shot_metadata = {};
        };
        ensureMetadata(props.postData);
        watch(() => props.postData, ensureMetadata, { deep: true });

        const scheduledAt = computed({
            get: () => props.postData.scheduled_at ? String(props.postData.scheduled_at).slice(0, 16) : '',
            set: (value) => { props.postData.scheduled_at = value || null; }
        });

        return { fields, scheduledAt };
    }
});
</script>
