<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { defineAsyncComponent } from 'vue';

const ChatLauncher = defineAsyncComponent(() => import('@D/components/inter-ui/chat/ChatLauncher.vue'));

const request = ref(null);
const open = payload => {
    if (!payload?.userId || !payload?.jobId) return;
    request.value = {
        userId: Number(payload.userId),
        payload: { type: 'job', id: payload.jobId },
    };
};

colibriEventBus.on('job:apply', open);
onBeforeUnmount(() => colibriEventBus.off('job:apply', open));
</script>

<template>
    <Teleport to="body">
        <ChatLauncher
            v-if="request"
            :user-id="request.userId"
            :payload="request.payload"
            @close="request = null"
        />
    </Teleport>
</template>
