<script setup>
import { GlassActionButton } from '@thegw/liquidglass-vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';

defineProps({ avatar: { type: String, default: '' } });
const openEditor = section => colibriEventBus.emit('post-editor:open', { section });
</script>

<template>
    <div class="ios-composer">
        <GlassActionButton class="ios-composer-action" :label="$t('editor.new_post')" size="md" type="button" :action="() => openEditor()">
            <img v-if="avatar" :src="avatar" alt="" width="40" height="40" loading="lazy" decoding="async">
            <span>{{ $t('editor.post_text_input_placeholder') }}</span>
        </GlassActionButton>
        <button type="button" class="ios-icon-button" :aria-label="$t('pages.upload_images')" :title="$t('pages.upload_images')" @click="openEditor('image')">
            <SvgIcon name="image-01" classes="size-5" />
        </button>
        <button type="button" class="ios-icon-button" :aria-label="$t('collection.add_to_collection')" :title="$t('collection.add_to_collection')" @click="openEditor('collection')">
            <SvgIcon name="folder-code" classes="size-5" />
        </button>
    </div>
</template>
