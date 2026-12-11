<script setup>
import { computed, ref } from 'vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import AddToCollectionDialog from '../collections/AddToCollectionDialog.vue';
import DsButton from '../design/DsButton.vue';

const props = defineProps({ post: { type: Object, required: true }, guest: Boolean });
const work = computed(() => props.post.relations?.cosplay_work);
const open = ref(false);
const added = ref(false);
function add() {
    if (props.guest) colibriEventBus.emit('auth-gate:request', {});
    else open.value = true;
}
</script>

<template>
    <section class="night-post-archive">
        <template v-if="work">
            <h2>{{ $t('pages.cosplay_archive') }}</h2>
            <dl class="night-archive-grid">
                <div v-if="work.character"><dt>{{ $t('cosplay.character') }}</dt><dd><RouterLink :to="{ name: 'character_show', params: { slug: work.character.slug } }">{{ work.character.name }}</RouterLink></dd></div>
                <div v-if="work.series"><dt>{{ $t('pages.series') }}</dt><dd><RouterLink :to="{ name: 'series_show', params: { slug: work.series.slug } }">{{ work.series.name }}</RouterLink></dd></div>
                <div v-if="work.costume_version"><dt>{{ $t('cosplay.costume') }}</dt><dd>{{ work.costume_version }}</dd></div>
                <div v-if="work.shooting_date"><dt>{{ $t('cosplay.date') }}</dt><dd><time :datetime="work.shooting_date">{{ work.shooting_date }}</time></dd></div>
                <div v-if="work.location"><dt>{{ $t('cosplay.location') }}</dt><dd>{{ work.location }}</dd></div>
                <div v-if="work.event_name"><dt>{{ $t('pages.event') }}</dt><dd>{{ work.event_name }}</dd></div>
            </dl>
            <ul v-if="work.credits?.length" class="night-credits" :aria-label="$t('cosplay.credits')">
                <li v-for="(credit, index) in work.credits" :key="index"><span>{{ $te(`cosplay.${credit.role}`) ? $t(`cosplay.${credit.role}`) : credit.role }}</span><span>{{ credit.name || `#${credit.user_id}` }}</span></li>
            </ul>
        </template>
        <DsButton variant="secondary" @click="add">{{ $t('collection.add_to_collection') }}</DsButton>
        <p v-if="added" class="night-feedback night-feedback--success" role="status">{{ $t('collection.added') }}</p>
        <AddToCollectionDialog :open="open" :post-id="post.id" @close="open = false" @added="added = true" />
    </section>
</template>
