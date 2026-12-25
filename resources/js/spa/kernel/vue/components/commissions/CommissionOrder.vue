<script setup>
import { computed, reactive } from 'vue';
import CommissionStatus from './CommissionStatus.vue';
import { formatDate, money } from './presentation.js';

const props = defineProps({ order: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['action']);
const delivery = reactive({ message: '', files: '', uploads: [] });
const review = reactive({ rating: 5, comment: '' });
const dispute = reactive({ reason: '' });
const isCny = computed(() => props.order.request.currency === 'CNY');
const canDispute = computed(() => ['escrowed', 'delivered'].includes(props.order.status));
const timeline = computed(() => [
    { title: '托管到账', date: props.order.created_at, done: true },
    { title: '提交交付', date: props.order.delivered_at },
    { title: props.order.status === 'refunded' ? '退款完成' : '验收结算', date: props.order.accepted_at, done: ['released', 'refunded'].includes(props.order.status) },
]);

function submitDelivery() {
    const body = new FormData();
    body.append('message', delivery.message.trim());
    delivery.files.split('\n').map((link) => link.trim()).filter(Boolean).forEach((link) => body.append('files[]', link));
    delivery.uploads.forEach((file) => body.append('uploads[]', file));
    emit('action', 'deliveries', body);
}
</script>

<template>
    <article class="commission-card commission-order">
        <header class="commission-card-header">
            <div>
                <h3><RouterLink :to="`/commissions/${order.request.uuid}`">{{ order.request.title }}</RouterLink></h3>
                <p class="commission-caption">{{ order.is_client ? '我是委托方' : '我是接单方' }} · {{ money(order.amount_cents, order.request.currency) }}</p>
                <p v-if="!isCny" class="commission-caption">历史外币订单：金额按原币保留；已有托管订单可继续按原币交付、验收与处理争议。</p>
            </div>
            <CommissionStatus :status="order.status" />
        </header>
        <ol class="commission-timeline" aria-label="交付进度">
            <li v-for="step in timeline" :key="step.title" :class="{ 'is-complete': step.done || step.date }">
                <span>{{ step.title }}</span>
                <time v-if="step.date" :datetime="step.date">{{ formatDate(step.date) }}</time>
                <span v-else class="commission-caption">{{ step.done ? '已完成' : '待完成' }}</span>
            </li>
        </ol>
        <p v-if="order.auto_release_at && order.status === 'delivered'" class="commission-caption">
            未发起争议时，托管款将于 {{ formatDate(order.auto_release_at) }} 自动结算。
        </p>
        <div v-for="(item, index) in order.deliveries" :key="index" class="commission-delivery">
            <time class="commission-caption" :datetime="item.created_at">{{ formatDate(item.created_at) }}</time>
            <p class="whitespace-pre-wrap">{{ item.message }}</p>
            <a v-for="(file, fileIndex) in item.files" :key="fileIndex" :href="file" target="_blank" rel="noopener" class="commission-link">
                查看交付文件 {{ fileIndex + 1 }}
            </a>
        </div>
        <form v-if="!order.is_client && canDispute" class="commission-form" @submit.prevent="submitDelivery">
            <label>交付说明<textarea v-model.trim="delivery.message" required minlength="5" maxlength="5000" rows="2"></textarea></label>
            <label>交付链接（每行一个）<textarea v-model="delivery.files" rows="2"></textarea></label>
            <label>上传交付文件<input type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" @change="delivery.uploads = Array.from($event.target.files)"></label>
            <button type="submit" class="commission-button" :disabled="busy">提交交付</button>
        </form>
        <button v-if="order.is_client && order.status === 'delivered'" type="button" class="commission-button commission-primary" :disabled="busy" @click="emit('action', 'accept')">
            确认验收并结算
        </button>
        <details v-if="canDispute" class="commission-dispute">
            <summary>申请争议处理</summary>
            <form class="commission-form" @submit.prevent="emit('action', 'disputes', { ...dispute })">
                <label>说明原因（至少 10 个字）<textarea v-model.trim="dispute.reason" required minlength="10" maxlength="5000" rows="2"></textarea></label>
                <button type="submit" class="commission-button" :disabled="busy">提交争议</button>
            </form>
        </details>
        <form v-if="order.is_client && order.status === 'released' && !order.review" class="commission-form" @submit.prevent="emit('action', 'reviews', { ...review })">
            <label>评分<select v-model="review.rating"><option v-for="rating in [5, 4, 3, 2, 1]" :key="rating" :value="rating">{{ rating }} 星</option></select></label>
            <label>评价<textarea v-model.trim="review.comment" required minlength="3" maxlength="3000" rows="2"></textarea></label>
            <button type="submit" class="commission-button" :disabled="busy">发表评价</button>
        </form>
        <div v-if="order.review" class="commission-delivery">
            <p class="commission-label">评价 · {{ order.review.rating }} 星</p>
            <p class="whitespace-pre-wrap">{{ order.review.comment }}</p>
        </div>
    </article>
</template>
