<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { GlassActionButton, GlassBadge, GlassButton, GlassSearch, GlassTabs } from '@thegw/liquidglass-vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { DsEmptyState } from '@/kernel/vue/components/design/index.js';
import CommissionFilters from './CommissionFilters.vue';
import CommissionOffers from './CommissionOffers.vue';
import CommissionOrder from './CommissionOrder.vue';
import CommissionStatus from './CommissionStatus.vue';
import { budgetLabel, categoryLabel, categoryOptions, deadlineLabel, defaultFilters, formatDate, money, queryFilters } from './presentation.js';

const props = defineProps({ authStore: { type: Object, required: true } });
const route = useRoute();
const router = useRouter();
const state = reactive({ loading: true, loadingMore: false, saving: false, error: '', loadError: false, message: '' });
const market = reactive({ requests: [], meta: { current_page: 1, has_more: false } });
const dashboard = reactive({ requests: [], orders: [], offers: [] });
const commission = ref(null);
const requestTitle = ref(null);
const filters = ref({ ...defaultFilters });
const search = ref('');
const searchLayers = computed(() => [{
    value: 'requests', label: '委托需求',
    items: market.requests.map(item => ({
        value: item.uuid, label: item.title, description: `${categoryLabel(item)} · ${budgetLabel(item)}`,
        keywords: [item.brief, categoryLabel(item), item.client?.name].filter(Boolean),
    })),
}]);
const openRequestForm = ref(false);
const dashboardTab = ref('requests');
const requestForm = reactive({ title: '', brief: '', category: '', customCategory: '', deadline: '', currency: '', budget_min: '', budget_max: '', reference_media: '' });
const offerForm = reactive({ price: '', message: '', delivery_days: 7 });
const isDashboard = computed(() => route.name === 'commissions_dashboard');
const isDetail = computed(() => route.name === 'commissions_show');
const myOffer = computed(() => commission.value?.offers?.find((offer) => offer.creator?.id === props.authStore.userData?.id));
const currentOrders = computed(() => dashboard.orders.filter((item) => ['escrowed', 'disputed'].includes(item.status)));
const acceptanceOrders = computed(() => dashboard.orders.filter((item) => item.status === 'delivered'));
const historicalOrders = computed(() => dashboard.orders.filter((item) => ['released', 'refunded'].includes(item.status)));
const dashboardTabs = computed(() => [
    { value: 'requests', label: '我的需求', count: dashboard.requests.length },
    { value: 'offers', label: '接单', count: dashboard.offers.length },
    { value: 'active', label: '进行中', count: currentOrders.value.length },
    { value: 'acceptance', label: '待验收', count: acceptanceOrders.value.length },
].map((item) => ({ ...item, 'aria-label': `${item.label}，${item.count} 条` })));
const selectedOrders = computed(() => {
    if (dashboardTab.value === 'active') return currentOrders.value;
    if (dashboardTab.value === 'acceptance') return acceptanceOrders.value;
    return historicalOrders.value.filter((item) => item.is_client === (dashboardTab.value === 'requests'));
});
const panelEmpty = computed(() => !selectedOrders.value.length && (
    dashboardTab.value === 'requests' ? !dashboard.requests.length : dashboardTab.value === 'offers' ? !dashboard.offers.length : true
));
const dashboardEmpty = { requests: '你还没有发布需求', offers: '你还没有提交报价', active: '暂无进行中的委托', acceptance: '暂无待验收的委托' };
let loadId = 0;

function errorMessage(error, fallback) {
    const response = error.response;
    const body = response?.data;
    const message = [...Object.values(body?.errors || {}).flat(), body?.message].find((item) => typeof item === 'string' && /[\u3400-\u9fff]/u.test(item));
    if (message) return message;
    if (response?.status === 401) return '请先登录再继续。';
    if (response?.status === 403) return '你没有权限执行这项操作。';
    if (response?.status === 404) return '这条记录已下架或暂时无法查看。';
    if (response?.status === 409) return '委托状态已更新，请刷新后重试。';
    if (response?.status === 422) return '提交的信息有误，请检查后重试。';
    if (response?.status === 429) return '操作太频繁，请稍后再试。';
    return fallback;
}

async function load(append = false, refresh = false) {
    const id = ++loadId;
    const dashboardPage = isDashboard.value;
    const detailId = isDetail.value ? route.params.uuid : null;
    state.loading = !append && !refresh;
    state.loadingMore = append;
    state.loadError = false;
    state.error = '';
    try {
        const api = colibriAPI().commissions();
        const page = append ? market.meta.current_page + 1 : 1;
        const response = dashboardPage ? await api.getFrom('dashboard') : detailId ? await api.getFrom(detailId)
            : await api.params({ ...queryFilters(filters.value), page }).getFrom('');
        if (id !== loadId) return;
        if (dashboardPage) Object.assign(dashboard, response.data.data);
        else if (detailId) commission.value = response.data.data;
        else {
            market.requests = append ? [...market.requests, ...response.data.data] : response.data.data;
            market.meta = response.data.meta;
        }
    } catch (error) {
        if (id !== loadId) return;
        state.error = errorMessage(error, '委托信息加载失败，请稍后重试。');
        state.loadError = true;
    } finally {
        if (id === loadId) Object.assign(state, { loading: false, loadingMore: false });
    }
}

watch(() => route.path, () => {
    commission.value = null;
    state.message = '';
    Object.assign(offerForm, { price: '', message: '', delivery_days: 7 });
    load();
}, { immediate: true });
watch(filters, () => load());
watch(() => route.query.publish, (value) => { if (value === '1' && !isDashboard.value && !isDetail.value) showRequestForm(); }, { immediate: true });

function requireAuth() {
    if (props.authStore.authCheck) return true;
    colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
    return false;
}

async function showRequestForm() {
    if (!requireAuth()) return;
    openRequestForm.value = true;
    await nextTick();
    requestTitle.value?.focus();
    if (!requestForm.currency) {
        try {
            const { data } = await colibriAPI().wallet().getFrom('data');
            if (!requestForm.currency) requestForm.currency = data.data.currency?.alpha_3_code || 'CNY';
        } catch {
            if (!requestForm.currency) requestForm.currency = 'CNY';
        }
    }
}

function toggleRequestForm() {
    if (isDashboard.value) return router.push('/commissions?publish=1');
    if (openRequestForm.value) openRequestForm.value = false;
    else return showRequestForm();
}

async function mutate(path, payload, message, after) {
    if (!requireAuth() || state.saving) return;
    const origin = route.path;
    Object.assign(state, { saving: true, error: '', loadError: false, message: '' });
    try {
        const api = colibriAPI().commissions();
        const response = await (payload ? api.with(payload) : api).sendTo(path);
        if (route.path !== origin) return;
        if (after) await after(response.data.data);
        else await load(false, true);
        if (message) state.message = message;
    } catch (error) {
        if (route.path === origin) state.error = errorMessage(error, '操作未完成，请稍后重试。');
    } finally { state.saving = false; }
}

function createRequest() {
    const { customCategory, ...data } = requestForm;
    const category = data.category === 'other' && customCategory ? customCategory : categoryOptions.find((option) => option.value === data.category)?.label;
    return mutate('', {
        ...data, category: data.category ? category : null, currency: data.currency.toUpperCase(),
        budget_min: data.budget_min === '' ? null : Math.round(Number(data.budget_min) * 100),
        budget_max: data.budget_max === '' ? null : Math.round(Number(data.budget_max) * 100),
        reference_media: data.reference_media.split('\n').map((link) => link.trim()).filter(Boolean),
    }, '需求已发布，创作者现在可以报价。', async (item) => {
        openRequestForm.value = false;
        await router.push(`/commissions/${item.uuid}`);
    });
}

function submitOffer() {
    const { price, ...offer } = offerForm;
    return mutate(`${commission.value.uuid}/offers`, { ...offer, price_cents: Math.round(Number(price) * 100), currency: commission.value.currency }, '报价已发送。');
}

function acceptOffer(offer) {
    return mutate(`offers/${offer.uuid}/accept`, null, '', async ({ payment_intent: intent, order }) => {
        if (intent.checkout_url) {
            window.location.assign(intent.checkout_url);
            return;
        }
        await load(false, true);
        state.message = order ? '托管款已到账，创作者可以开始工作。' : '等待确认付款，稍后可刷新查看进度。';
    });
}

function withdrawOffer(offer) {
    return mutate(`offers/${offer.uuid}/withdraw`, null, '报价已撤回。');
}

function orderAction(order, action, payload) {
    const messages = { deliveries: '已提交交付，委托方有 7 天时间验收。', accept: '已验收，托管款已结算。', disputes: '争议已提交，处理期间托管款将暂停结算。', reviews: '评价已发布。' };
    return mutate(`orders/${order.uuid}/${action}`, payload, messages[action]);
}

function clearValidation(event) {
    event.target.setCustomValidity?.('');
}

function localizeValidation(event) {
    const field = event.target;
    const validity = field.validity;
    field.setCustomValidity(validity.valueMissing ? '请填写此项。'
        : validity.tooShort ? `请至少输入 ${field.minLength} 个字。`
        : validity.tooLong ? `请输入不超过 ${field.maxLength} 个字。`
        : validity.patternMismatch ? '请输入三位英文字母表示的币种代码，例如 CNY。'
        : '请输入符合要求的值。');
}
</script>

<template>
    <main class="night-page night-commissions" lang="zh-CN" @invalid.capture="localizeValidation" @input="clearValidation">
        <header class="commission-page-header">
            <div>
                <RouterLink v-if="isDetail || isDashboard" to="/commissions" class="commission-link">返回委托市场</RouterLink>
                <h1>{{ isDashboard ? '委托工作台' : isDetail ? (commission?.title || '委托详情') : '委托市场' }}</h1>
                <p v-if="!isDetail">{{ isDashboard ? '管理需求、报价与交付。' : '发布创作需求，或挑一份擅长的委托。' }}</p>
            </div>
            <div v-if="!isDetail" class="commission-actions">
                <RouterLink v-if="!isDashboard && authStore.authCheck" to="/commissions/dashboard" class="commission-button">我的工作台</RouterLink>
                <GlassActionButton class="commission-button commission-primary commission-publish" :aria-expanded="isDashboard ? undefined : openRequestForm"
                    :label="openRequestForm && !isDashboard ? '收起表单' : '发布需求'" :action="toggleRequestForm" :reset-after="200" />
            </div>
        </header>

        <div v-if="state.error" class="night-feedback night-feedback--error" role="alert">
            <p>{{ state.error }}</p>
            <button v-if="state.loadError" type="button" class="commission-button" @click="load()">重试</button>
        </div>
        <p v-if="state.message" class="night-feedback night-feedback--success" role="status">{{ state.message }}</p>

        <form v-if="openRequestForm && !isDashboard && !isDetail" class="commission-card commission-form" @submit.prevent="createRequest">
            <h2>填写委托需求</h2>
            <label>需求标题<input ref="requestTitle" v-model.trim="requestForm.title" required minlength="5" maxlength="180" placeholder="用一句话描述你想做什么"></label>
            <label>需求说明<textarea v-model.trim="requestForm.brief" required minlength="20" maxlength="10000" rows="5" placeholder="说明作品用途、风格与交付要求"></textarea></label>
            <div class="commission-two-columns">
                <label>委托类型<select v-model="requestForm.category"><option value="">请选择</option><option v-for="option in categoryOptions.slice(1)" :key="option.value" :value="option.value">{{ option.label }}</option></select></label>
                <label>交付期限（选填）<input v-model="requestForm.deadline" type="date"></label>
                <label v-if="requestForm.category === 'other'">补充类型（选填）<input v-model.trim="requestForm.customCategory" maxlength="100"></label>
                <label>币种（与钱包一致）<input v-model.trim="requestForm.currency" required maxlength="3" pattern="[A-Za-z]{3}" autocomplete="off"></label>
                <label>最低预算（选填）<input v-model="requestForm.budget_min" type="number" min="0" step=".01"></label>
                <label>最高预算（选填）<input v-model="requestForm.budget_max" type="number" min=".01" step=".01"></label>
            </div>
            <label>参考链接（每行一个，最多 8 个）<textarea v-model="requestForm.reference_media" rows="2"></textarea></label>
            <GlassButton type="submit" class="commission-button commission-primary" :disabled="state.saving" :swell="false" :pull="false">{{ state.saving ? '发布中…' : '发布需求' }}</GlassButton>
        </form>

        <template v-if="!isDashboard && !isDetail">
            <GlassSearch v-model="search" class="commission-search" label="搜索已加载的委托" placeholder="搜索委托、类型或委托人"
                :layers="searchLayers" empty="已加载的委托中暂无匹配结果" :limit="8" tempo="quick"
                @select="router.push(`/commissions/${$event}`)" />
            <CommissionFilters v-model="filters" />
        </template>

        <div v-if="state.loading" class="commission-market-grid" aria-label="正在加载委托" aria-busy="true" role="status">
            <div v-for="n in 4" :key="n" class="commission-skeleton" aria-hidden="true"></div>
        </div>
        <section v-else-if="isDashboard && (!state.loadError || dashboard.requests.length || dashboard.orders.length || dashboard.offers.length)" class="commission-stack" aria-label="工作台">
            <div class="commission-drawer-segments">
                <GlassTabs v-model="dashboardTab" :options="dashboardTabs" label="工作台分段" class="ios-tabs commission-dashboard-tabs" highlight-class-name="ios-tab-selection">
                    <template #icon="{ option }"><GlassBadge :text="String(option.count)" class="ios-badge commission-count" /></template>
                </GlassTabs>
            </div>
            <template v-if="dashboardTab === 'requests'">
                <article v-for="item in dashboard.requests" :key="item.uuid" class="commission-card">
                    <div class="commission-card-header">
                        <div>
                            <h2><RouterLink :to="`/commissions/${item.uuid}`">{{ item.title }}</RouterLink></h2>
                            <p class="commission-caption">{{ budgetLabel(item) }} · {{ item.offers_count }} 份报价</p>
                        </div>
                        <CommissionStatus :status="item.status" />
                    </div>
                    <CommissionOffers :item="item" :busy="state.saving" @accept="acceptOffer" />
                    <button v-if="item.status === 'open'" type="button" class="commission-button" :disabled="state.saving" @click="mutate(`${item.uuid}/cancel`, null, '需求已取消。')">取消需求</button>
                </article>
            </template>
            <template v-if="dashboardTab === 'offers'">
                <article v-for="offer in dashboard.offers" :key="offer.uuid" class="commission-card">
                    <div class="commission-card-header">
                        <div>
                            <h2 v-if="offer.request"><RouterLink :to="`/commissions/${offer.request.uuid}`">{{ offer.request.title }}</RouterLink></h2>
                            <p class="commission-caption">{{ money(offer.price_cents, offer.currency) }} · 预计 {{ offer.delivery_days }} 天交付</p>
                        </div>
                        <CommissionStatus :status="offer.status" />
                    </div>
                    <button v-if="offer.status === 'pending'" type="button" class="commission-button" :disabled="state.saving" @click="withdrawOffer(offer)">撤回报价</button>
                </article>
            </template>
            <CommissionOrder v-for="order in selectedOrders" :key="order.uuid" :order="order" :busy="state.saving" @action="(action, payload) => orderAction(order, action, payload)" />
            <DsEmptyState v-if="panelEmpty" :title="dashboardEmpty[dashboardTab]">
                <GlassActionButton v-if="dashboardTab === 'requests'" class="commission-button commission-primary commission-publish"
                    label="发布需求" :action="toggleRequestForm" :reset-after="200" />
                <RouterLink v-if="dashboardTab === 'offers'" to="/commissions" class="commission-button">浏览需求</RouterLink>
            </DsEmptyState>
        </section>
        <template v-else-if="isDetail && commission">
            <article class="commission-card commission-stack">
                <div class="commission-card-header">
                    <div class="commission-stack-tight">
                        <p class="commission-budget">{{ budgetLabel(commission) }}</p>
                        <p>{{ deadlineLabel(commission.deadline) }}</p>
                        <p class="commission-caption">
                            {{ categoryLabel(commission) }} · {{ commission.offers_count }} 份报价
                            <template v-if="commission.client"> · <RouterLink :to="`/@${commission.client.username}`" class="commission-link">{{ commission.client.name }}</RouterLink></template>
                        </p>
                    </div>
                    <CommissionStatus :status="commission.status" />
                </div>
                <p class="commission-brief whitespace-pre-wrap">{{ commission.brief }}</p>
                <div v-if="commission.reference_media?.length" class="commission-actions">
                    <a v-for="(media, index) in commission.reference_media" :key="index" :href="media" target="_blank" rel="noopener" class="commission-button">参考链接 {{ index + 1 }}</a>
                </div>
            </article>
            <section class="commission-card commission-quote ios-glass">
                <h2>{{ commission.is_owner ? '收到的报价' : '委托报价' }}</h2>
                <p class="commission-caption">接受报价后，委托方需先支付托管款。创作者交付后，委托方有 7 天验收，确认验收后结算。到期未验收且无争议时，系统自动结算。</p>
                <CommissionOffers v-if="commission.is_owner" :item="commission" :busy="state.saving" @accept="acceptOffer" />
                <p v-if="commission.is_owner && !commission.offers?.length" class="commission-caption">还没有收到报价。</p>
                <template v-if="myOffer">
                    <div class="commission-card-header">
                        <p>我的报价 · {{ money(myOffer.price_cents, myOffer.currency) }} · {{ myOffer.delivery_days }} 天交付</p>
                        <CommissionStatus :status="myOffer.status" />
                    </div>
                    <button v-if="myOffer.status === 'pending' && commission.status === 'open'" type="button" class="commission-button" :disabled="state.saving" @click="withdrawOffer(myOffer)">撤回报价</button>
                </template>
                <form v-else-if="commission.status === 'open' && !commission.is_owner && authStore.authCheck" class="commission-form" @submit.prevent="submitOffer">
                    <div class="commission-two-columns">
                        <label>报价金额（{{ commission.currency }}）<input v-model="offerForm.price" type="number" min=".01" step=".01" required></label>
                        <label>预计交付天数<input v-model="offerForm.delivery_days" type="number" min="1" max="365" required></label>
                    </div>
                    <label>方案说明<textarea v-model.trim="offerForm.message" required minlength="10" maxlength="5000" rows="3"></textarea></label>
                    <button type="submit" class="commission-button commission-primary" :disabled="state.saving">发送报价</button>
                </form>
                <button v-else-if="commission.status === 'open' && !authStore.authCheck" type="button" class="commission-button" @click="requireAuth">登录后报价</button>
            </section>
            <CommissionOrder v-if="commission.order" :key="commission.order.uuid" :order="commission.order" :busy="state.saving"
                @action="(action, payload) => orderAction(commission.order, action, payload)" />
        </template>
        <template v-else-if="!isDashboard && !isDetail && (!state.loadError || market.requests.length)">
            <section v-if="market.requests.length" class="commission-market-grid" aria-label="委托需求列表" :aria-busy="state.loadingMore">
                <article v-for="item in market.requests" :key="item.uuid" class="commission-card commission-market-card">
                    <div class="commission-card-header">
                        <p class="commission-label">{{ categoryLabel(item) }}</p>
                        <CommissionStatus :status="item.status" />
                    </div>
                    <h2><RouterLink :to="`/commissions/${item.uuid}`" class="commission-card-link">{{ item.title }}</RouterLink></h2>
                    <p class="commission-budget">{{ budgetLabel(item) }}</p>
                    <p class="commission-label">{{ deadlineLabel(item.deadline) }}</p>
                    <p class="commission-caption line-clamp-2">{{ item.brief }}</p>
                    <p class="commission-caption">{{ item.client?.name }} · {{ item.offers_count }} 份报价 · <time :datetime="item.created_at">{{ formatDate(item.created_at) }}</time></p>
                </article>
            </section>
            <DsEmptyState v-else title="暂时没有符合条件的需求" description="试试调整筛选条件，也可以发布自己的需求。">
                <GlassActionButton class="commission-button commission-primary commission-publish" label="发布需求" :action="showRequestForm" :reset-after="200" />
            </DsEmptyState>
            <div v-if="market.meta.has_more" class="commission-actions justify-center">
                <button type="button" class="commission-button" :disabled="state.loadingMore" @click="load(true)">{{ state.loadingMore ? '加载中…' : '加载更多' }}</button>
            </div>
        </template>
    </main>
</template>
