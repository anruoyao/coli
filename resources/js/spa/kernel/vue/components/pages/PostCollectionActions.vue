<script setup>
import { ref } from 'vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import AddToCollectionDialog from '../collections/AddToCollectionDialog.vue';
import DsButton from '../design/DsButton.vue';

const props = defineProps({ post: { type: Object, required: true }, guest: Boolean });
const open = ref(false);
const added = ref(false);
function add() {
    if (props.guest) colibriEventBus.emit('auth-gate:request', {});
    else open.value = true;
}
</script>

<template>
    <section class="night-post-collection-actions">
        <DsButton variant="secondary" @click="add">{{ $t('collection.add_to_collection') }}</DsButton>
        <p v-if="added" class="night-feedback night-feedback--success" role="status">{{ $t('collection.added') }}</p>
        <AddToCollectionDialog :open="open" :post-id="post.id" @close="open = false" @added="added = true" />
    </section>
</template>
