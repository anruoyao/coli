<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import NotificationsCenter from './NotificationsCenter.vue';

const props = defineProps({ store: { type: Object, required: true }, mobile: Boolean, standalone: Boolean });
const router = useRouter();
const dialog = ref(null);
let trigger;

onMounted(() => {
    if (props.standalone || !dialog.value) return;
    trigger = document.activeElement;
    dialog.value.showModal();
});
onBeforeUnmount(() => {
    if (props.standalone || !dialog.value) return;
    dialog.value.close();
    trigger?.focus();
});

function close() {
    if (props.standalone) router.push({ name: 'home_index' });
    else props.store.closeNotifications();
}
</script>

<template>
    <component :is="standalone ? 'main' : 'dialog'" ref="dialog" class="notification-surface"
        :class="{ 'notification-page': standalone, 'notification-dialog': !standalone, 'notification-surface-mobile': mobile }"
        :aria-label="$t('notifs.notifications_title')" @cancel.prevent="close" @click.self="!standalone && close()">
        <NotificationsCenter :store="store" :mobile="mobile" :standalone="standalone" @close="close">
            <template #default="{ item }"><slot :item="item" /></template>
            <template #footer><slot name="footer" /></template>
        </NotificationsCenter>
    </component>
</template>
