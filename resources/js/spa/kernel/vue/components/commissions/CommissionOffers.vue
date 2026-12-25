<script setup>
import CommissionStatus from './CommissionStatus.vue';
import { money } from './presentation.js';

defineProps({ item: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['accept']);
</script>

<template>
    <ul v-if="item.offers?.length" class="commission-offer-list">
        <li v-for="offer in item.offers" :key="offer.uuid" class="commission-offer">
            <div>
                <RouterLink v-if="offer.creator" :to="`/@${offer.creator.username}`" class="commission-link">{{ offer.creator.name }}</RouterLink>
                <p class="commission-caption">预计 {{ offer.delivery_days }} 天交付</p>
                <p class="whitespace-pre-wrap">{{ offer.message }}</p>
            </div>
            <div class="commission-actions">
                <strong>{{ money(offer.price_cents, offer.currency) }}</strong>
                <CommissionStatus :status="offer.status" />
                <button v-if="item.currency === 'CNY' && item.status === 'open' && offer.status === 'pending'" type="button" class="commission-button commission-primary" :disabled="busy" @click="emit('accept', offer)">
                    接受报价并托管
                </button>
            </div>
        </li>
    </ul>
</template>
