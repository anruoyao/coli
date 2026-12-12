<script setup>
import { colibriEventBus } from '@/kernel/events/bus/index.js';

defineProps({ avatar: { type: String, default: '' } });
const openEditor = (section) => colibriEventBus.emit('post-editor:open', { section });
</script>

<template>
    <div class="ios-composer ios-glass">
        <button type="button" class="ios-composer-prompt" @click="openEditor()">
            <img v-if="avatar" :src="avatar" alt="" width="40" height="40">
            <span>分享你的作品…</span>
        </button>
        <button type="button" class="ios-icon-button" aria-label="添加图片" title="添加图片" @click="openEditor('image')">
            <SvgIcon name="image-01" classes="size-5" />
        </button>
        <button type="button" class="ios-icon-button" aria-label="加入合集" title="加入合集" @click="openEditor('collection')">
            <SvgIcon name="folder-code" classes="size-5" />
        </button>
    </div>
</template>
