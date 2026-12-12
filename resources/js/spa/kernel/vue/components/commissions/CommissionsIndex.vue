<template>
    <main class="night-page night-commissions mx-auto max-w-5xl px-4 py-6 text-lab-pr2">
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-b-bord-pr pb-5">
            <div>
                <p class="mb-2 text-cap-s font-semibold uppercase tracking-wider text-lab-sc">Creator marketplace</p>
                <h1 class="text-title-1 font-semibold">{{ isDashboard ? 'Commission dashboard' : 'Creative commissions' }}</h1>
                <p class="mt-2 max-w-2xl text-par-m text-lab-sc">{{ isDashboard ? 'Track requests, escrow orders, delivery and reviews.' : 'Find a creator for your next idea, or offer your craft to a client.' }}</p>
            </div>
            <div class="flex gap-2">
                <RouterLink v-if="!isDashboard && authStore.authCheck" to="/commissions/dashboard" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-medium hover:bg-fill-fv">My dashboard</RouterLink>
                <button v-if="!isDashboard && !isDetail" type="button" class="rounded-full bg-lab-pr2 px-4 py-2 text-par-s font-medium text-bg-pr" @click="openRequestForm = !openRequestForm">{{ openRequestForm ? 'Close request' : 'Post a request' }}</button>
                <RouterLink v-if="isDashboard" to="/commissions" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-medium hover:bg-fill-fv">Explore requests</RouterLink>
            </div>
        </header>

        <div v-if="state.error" role="alert" class="night-feedback night-feedback--error">
            <p>{{ state.error }}</p><button v-if="state.loadError" type="button" class="ds-button ds-button--secondary" @click="load">Retry</button>
        </div>
        <p v-if="state.message" role="status" class="night-feedback night-feedback--success">{{ state.message }}</p>

        <form v-if="openRequestForm && !isDashboard && !isDetail" class="mb-6 grid gap-4 rounded-2xl border border-bord-pr bg-bg-pr p-5" @submit.prevent="createRequest">
            <h2 class="text-title-3 font-semibold">Describe the commission</h2>
            <label class="grid gap-1 text-par-s font-medium">Title
                <input v-model.trim="requestForm.title" required minlength="5" maxlength="180" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal">
            </label>
            <label class="grid gap-1 text-par-s font-medium">Brief
                <textarea v-model.trim="requestForm.brief" required minlength="20" maxlength="10000" rows="5" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal"></textarea>
            </label>
            <div class="grid gap-4 sm:grid-cols-3">
                <label class="grid gap-1 text-par-s font-medium">Currency
                    <input v-model.trim="requestForm.currency" maxlength="3" pattern="[A-Za-z]{3}" required class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal uppercase">
                </label>
                <label class="grid gap-1 text-par-s font-medium">Category
                    <input v-model.trim="requestForm.category" maxlength="100" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal">
                </label>
                <label class="grid gap-1 text-par-s font-medium">Deadline
                    <input v-model="requestForm.deadline" type="date" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal">
                </label>
                <label class="grid gap-1 text-par-s font-medium">Minimum budget ({{ requestForm.currency }})
                    <input v-model="requestForm.budget_min" type="number" min="0" step="0.01" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal">
                </label>
                <label class="grid gap-1 text-par-s font-medium">Maximum budget ({{ requestForm.currency }})
                    <input v-model="requestForm.budget_max" type="number" min="0.01" step="0.01" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal">
                </label>
            </div>
            <label class="grid gap-1 text-par-s font-medium">Reference links, one URL per line
                <textarea v-model="requestForm.reference_media" rows="2" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 font-normal"></textarea>
            </label>
            <button :disabled="state.saving" class="w-fit rounded-full bg-lab-pr2 px-5 py-2 text-par-s font-semibold text-bg-pr disabled:opacity-50">{{ state.saving ? 'Saving…' : 'Publish request' }}</button>
        </form>

        <form v-if="!isDashboard && !isDetail" class="mb-5 grid gap-3 rounded-2xl border border-bord-pr bg-bg-pr p-4 sm:grid-cols-6" @submit.prevent="loadMarket">
            <input v-model.trim="filters.category" placeholder="Category" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s">
            <input v-model="filters.budget_min" type="number" min="0" step="0.01" placeholder="Min budget, USD" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s">
            <input v-model="filters.budget_max" type="number" min="0" step="0.01" placeholder="Max budget, USD" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s">
            <select v-model="filters.currency" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><option value="USD">USD</option><option value="EUR">EUR</option><option value="CNY">CNY</option><option value="GBP">GBP</option><option value="JPY">JPY</option></select>
            <select v-model="filters.deadline_days" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><option value="">Any deadline</option><option value="7">Within 7 days</option><option value="30">Within 30 days</option><option value="90">Within 90 days</option></select>
            <select v-model="filters.sort" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><option value="latest">Recently posted</option><option value="budget_low">Lower budget</option><option value="budget_high">Higher budget</option><option value="deadline">Soonest deadline</option></select>
            <button class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold hover:bg-fill-fv sm:col-span-6 sm:justify-self-end">Apply filters</button>
        </form>

        <div v-if="state.loading" class="commission-skeleton-list" aria-label="Loading commissions" aria-busy="true"><div v-for="n in 4" :key="n" class="commission-skeleton"></div></div>

        <section v-else-if="isDashboard" class="grid gap-8">
            <div>
                <h2 class="mb-3 text-title-3 font-semibold">My requests</h2>
                <div v-if="dashboard.requests.length" class="grid gap-3">
                    <article v-for="item in dashboard.requests" :key="item.uuid" class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div><RouterLink :to="`/commissions/${item.uuid}`" class="font-semibold hover:underline">{{ item.title }}</RouterLink><p class="mt-1 text-par-s text-lab-sc">{{ item.status }} · {{ item.offers_count }} offers</p></div>
                            <span class="flex items-center gap-3"><span class="rounded-full bg-fill-fv px-3 py-1 text-cap-s">{{ budgetLabel(item) }}</span><button v-if="item.status === 'open'" class="text-cap-s underline" @click="cancelRequest(item)">Cancel request</button></span>
                        </div>
                        <div v-if="item.offers?.length" class="mt-4 grid gap-3 border-t border-bord-pr pt-3">
                            <div v-for="offer in item.offers" :key="offer.uuid" class="flex flex-wrap items-center justify-between gap-3">
                                <div><RouterLink :to="`/@${offer.creator.username}`" class="font-medium hover:underline">{{ offer.creator.name }}</RouterLink><p class="text-par-s text-lab-sc">{{ offer.delivery_days }} days · {{ offer.message }}</p></div>
                                <div class="flex items-center gap-3"><span class="font-semibold">{{ money(offer.price_cents, offer.currency) }}</span><button v-if="item.status === 'open' && offer.status === 'pending'" class="rounded-full bg-lab-pr2 px-4 py-2 text-cap-s font-semibold text-bg-pr" @click="acceptOffer(offer)">Accept & escrow</button></div>
                            </div>
                        </div>
                    </article>
                </div>
                <p v-else class="rounded-xl border border-dashed border-bord-pr p-6 text-par-s text-lab-sc">No requests yet.</p>
            </div>
            <div>
                <h2 class="mb-3 text-title-3 font-semibold">Orders and offers</h2>
                <div v-if="dashboard.offers.length" class="mb-4 grid gap-2"><article v-for="offer in dashboard.offers" :key="offer.uuid" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-bord-pr p-4"><div><RouterLink :to="`/commissions/${offer.request.uuid}`" class="font-medium hover:underline">{{ offer.request.title }}</RouterLink><p class="text-par-s text-lab-sc">{{ offer.status }} · {{ offer.delivery_days }} days</p></div><div class="flex items-center gap-3"><span class="font-semibold">{{ money(offer.price_cents, offer.currency) }}</span><button v-if="offer.status === 'pending'" class="text-cap-s underline" @click="withdrawDashboardOffer(offer)">Withdraw</button></div></article></div>
                <div v-if="dashboard.orders.length" class="grid gap-4">
                    <article v-for="order in dashboard.orders" :key="order.uuid" class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="font-semibold">{{ order.request.title }}</h3><p class="text-par-s text-lab-sc">{{ order.status }} · {{ order.is_client ? 'client' : 'creator' }} · {{ money(order.amount_cents, order.request.currency || 'USD') }}</p></div><span v-if="order.auto_release_at && order.status === 'delivered'" class="text-cap-s text-lab-sc">Auto-release {{ formatDate(order.auto_release_at) }}</span></div>
                        <div v-for="delivery in order.deliveries" :key="delivery.created_at" class="mt-3 rounded-xl bg-fill-fv p-3"><p class="whitespace-pre-line text-par-s">{{ delivery.message }}</p><a v-for="file in delivery.files" :key="file" :href="file" target="_blank" rel="noopener" class="mr-3 mt-2 inline-block text-cap-s underline">Open delivery file</a></div>
                        <form v-if="!order.is_client && ['escrowed','delivered'].includes(order.status)" class="mt-4 grid gap-2" @submit.prevent="deliver(order)"><textarea v-model="deliveryForms[order.uuid].message" required minlength="5" maxlength="5000" placeholder="Delivery note" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"></textarea><input v-model="deliveryForms[order.uuid].files" placeholder="Delivery links, one per line" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><input type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" class="text-par-s" @change="setDeliveryUploads(order, $event)"><button class="w-fit rounded-full border border-bord-pr px-4 py-2 text-cap-s font-semibold">Submit delivery</button></form>
                        <form v-if="order.is_client && order.status === 'delivered'" class="mt-4" @submit.prevent="acceptDelivery(order)"><button class="rounded-full bg-lab-pr2 px-4 py-2 text-par-s font-semibold text-bg-pr">Accept and release escrow</button></form>
                        <form v-if="order.status === 'escrowed' || order.status === 'delivered'" class="mt-3" @submit.prevent="openDispute(order)"><input v-model="disputeForms[order.uuid]" required minlength="10" placeholder="Dispute reason" class="mr-2 rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><button class="text-cap-s font-semibold underline">Submit dispute</button></form>
                        <form v-if="order.is_client && order.status === 'released' && !order.review" class="mt-4 grid gap-2 sm:grid-cols-[120px_1fr_auto]" @submit.prevent="review(order)"><select v-model="reviewForms[order.uuid].rating" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><option v-for="rating in [5,4,3,2,1]" :key="rating" :value="rating">{{ rating }} stars</option></select><input v-model.trim="reviewForms[order.uuid].comment" required minlength="3" maxlength="3000" placeholder="Share your experience" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2 text-par-s"><button class="rounded-full border border-bord-pr px-4 py-2 text-cap-s font-semibold">Post review</button></form>
                        <p v-if="order.review" class="mt-3 text-par-s">{{ '★'.repeat(order.review.rating) }} {{ order.review.comment }}</p>
                    </article>
                </div>
                <p v-else class="rounded-xl border border-dashed border-bord-pr p-6 text-par-s text-lab-sc">No active orders yet.</p>
            </div>
        </section>

        <section v-else-if="isDetail" class="rounded-2xl border border-bord-pr bg-bg-pr p-5 sm:p-7">
            <div class="mb-5 flex flex-wrap items-center gap-2 text-cap-s text-lab-sc"><RouterLink to="/commissions" class="underline">All requests</RouterLink><span>/</span><span>{{ commission?.category || 'Creative request' }}</span></div>
            <template v-if="commission">
                <div class="flex flex-wrap items-start justify-between gap-4"><div><h2 class="text-title-2 font-semibold">{{ commission.title }}</h2><p class="mt-2 text-par-s text-lab-sc">By <RouterLink :to="`/@${commission.client?.username}`" class="underline">{{ commission.client?.name || 'Client' }}</RouterLink> · {{ commission.status }}</p></div><span class="rounded-full bg-fill-fv px-3 py-1 text-par-s font-semibold">{{ budgetLabel(commission) }}</span></div>
                <p class="mt-6 whitespace-pre-line text-par-m leading-7">{{ commission.brief }}</p>
                <div v-if="commission.reference_media?.length" class="mt-5 flex flex-wrap gap-3"><a v-for="media in commission.reference_media" :key="media" :href="media" target="_blank" rel="noopener" class="rounded-full border border-bord-pr px-3 py-2 text-cap-s underline">Reference</a></div>
                <p class="mt-5 text-par-s text-lab-sc">{{ commission.category || 'Uncategorized' }}<span v-if="commission.deadline"> · Deadline {{ commission.deadline }}</span><span> · {{ commission.offers_count }} offers</span></p>
                <form v-if="commission.status === 'open' && !commission.is_owner && authStore.authCheck" class="mt-8 grid gap-3 border-t border-bord-pr pt-5 sm:grid-cols-2" @submit.prevent="submitOffer"><h3 class="text-title-3 font-semibold sm:col-span-2">Make an offer</h3><label class="grid gap-1 text-par-s">Price in {{ commission.currency }}<input v-model="offerForm.price" type="number" min="0.01" step="0.01" required class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2"></label><label class="grid gap-1 text-par-s">Delivery days<input v-model="offerForm.delivery_days" type="number" min="1" max="365" required class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2"></label><label class="grid gap-1 text-par-s sm:col-span-2">Proposal<textarea v-model.trim="offerForm.message" required minlength="10" maxlength="5000" rows="3" class="rounded-lg border border-bord-pr bg-bg-pr px-3 py-2"></textarea></label><button class="w-fit rounded-full bg-lab-pr2 px-5 py-2 text-par-s font-semibold text-bg-pr">Send offer</button></form>
                <button v-if="commission.status === 'open' && !commission.is_owner && !authStore.authCheck" class="mt-8 rounded-full border border-bord-pr px-5 py-2 text-par-s font-semibold" @click="openAuthGate">Sign in to make an offer</button>
                <div v-if="commission.is_owner && commission.offers?.length" class="mt-8 border-t border-bord-pr pt-5"><h3 class="mb-3 text-title-3 font-semibold">Creator offers</h3><div v-for="offer in commission.offers" :key="offer.uuid" class="flex flex-wrap items-center justify-between gap-3 border-b border-bord-pr py-3"><div><RouterLink :to="`/@${offer.creator.username}`" class="font-medium underline">{{ offer.creator.name }}</RouterLink><p class="text-par-s text-lab-sc">{{ offer.delivery_days }} days · {{ offer.message }}</p></div><div class="flex items-center gap-3"><span class="font-semibold">{{ money(offer.price_cents, offer.currency) }}</span><button v-if="offer.status === 'pending' && commission.status === 'open'" class="rounded-full bg-lab-pr2 px-4 py-2 text-cap-s font-semibold text-bg-pr" @click="acceptOffer(offer)">Accept & escrow</button></div></div></div>
                <div v-if="myOffer && myOffer.status === 'pending' && commission.status === 'open'" class="mt-6 border-t border-bord-pr pt-4"><p class="mb-2 text-par-s">Your offer · {{ money(myOffer.price_cents, myOffer.currency) }} · {{ myOffer.delivery_days }} days</p><button class="text-cap-s underline" @click="withdrawOffer">Withdraw offer</button></div>
            </template>
            <p v-else class="py-10 text-center text-par-s text-lab-sc">This request is unavailable.</p>
        </section>

        <section v-else class="grid gap-3 sm:grid-cols-2">
            <article v-for="item in market.requests" :key="item.uuid" class="rounded-2xl border border-bord-pr bg-bg-pr p-5 transition hover:bg-fill-fv">
                <div class="mb-3 flex items-start justify-between gap-3"><span class="text-cap-s text-lab-sc">{{ item.category || 'Uncategorized' }}<span v-if="item.deadline"> · Due {{ item.deadline }}</span></span><span class="rounded-full bg-fill-fv px-3 py-1 text-cap-s">{{ item.offers_count }} offers</span></div>
                <RouterLink :to="`/commissions/${item.uuid}`" class="text-title-3 font-semibold hover:underline">{{ item.title }}</RouterLink>
                <p class="mt-2 line-clamp-3 whitespace-pre-line text-par-s leading-6 text-lab-sc">{{ item.brief }}</p>
                <div class="mt-5 flex items-end justify-between gap-3"><span class="font-semibold">{{ budgetLabel(item) }}</span><RouterLink :to="`/commissions/${item.uuid}`" class="text-cap-s font-semibold underline">View request</RouterLink></div>
                <p class="mt-3 text-cap-s text-lab-sc">Posted by {{ item.client?.name }}</p>
            </article>
            <p v-if="!market.requests.length" class="rounded-xl border border-dashed border-bord-pr p-8 text-center text-par-s text-lab-sc sm:col-span-2">No open requests match these filters.</p>
        </section>

        <div v-if="!isDashboard && !isDetail && market.meta.has_more" class="py-6 text-center"><button class="rounded-full border border-bord-pr px-5 py-2 text-par-s font-semibold" @click="loadMore">Load more</button></div>
    </main>
</template>

<script>
import { computed, defineComponent, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';

export default defineComponent({
    props: { authStore: { type: Object, required: true } },
    setup(props) {
        const route = useRoute();
        const router = useRouter();
        const authStore = props.authStore;
        const state = reactive({ loading: true, saving: false, error: '', loadError: false, message: '' });
        const market = reactive({ requests: [], meta: { current_page: 1, has_more: false } });
        const dashboard = reactive({ requests: [], orders: [], offers: [] });
        const commission = ref(null);
        const openRequestForm = ref(false);
        const filters = reactive({ category: '', currency: 'USD', budget_min: '', budget_max: '', deadline_days: '', sort: 'latest' });
        const requestForm = reactive({ title: '', brief: '', category: '', deadline: '', currency: 'USD', budget_min: '', budget_max: '', reference_media: '' });
        const offerForm = reactive({ price: '', message: '', delivery_days: 7 });
        const deliveryForms = reactive({});
        const reviewForms = reactive({});
        const disputeForms = reactive({});
        const isDashboard = computed(() => route.path === '/commissions/dashboard');
        const isDetail = computed(() => Boolean(route.params.uuid));
        const myOffer = computed(() => commission.value?.offers?.find((offer) => offer.creator?.id === authStore.userData?.id));

        const queryFilters = () => {
            const params = { sort: filters.sort };
            if (filters.category) params.category = filters.category;
            if (filters.currency) params.currency = filters.currency;
            if (filters.budget_min !== '') params.budget_min = Math.round(Number(filters.budget_min) * 100);
            if (filters.budget_max !== '') params.budget_max = Math.round(Number(filters.budget_max) * 100);
            if (filters.deadline_days) params.deadline_days = filters.deadline_days;
            return params;
        };

        const handleError = (error, loadFailure = false) => {
            state.error = error.response?.data?.message || Object.values(error.response?.data?.errors || {})[0]?.[0] || 'The request could not be completed.';
            state.loadError = loadFailure;
        };

        const loadMarket = async (append = false) => {
            state.loading = true;
            state.error = '';
            state.loadError = false;
            try {
                const page = append ? market.meta.current_page + 1 : 1;
                const response = await colibriAPI().commissions().params({ ...queryFilters(), page }).getFrom('');
                market.requests = append ? [...market.requests, ...response.data.data] : response.data.data;
                market.meta = response.data.meta;
            } catch (error) {
                handleError(error, true);
            } finally {
                state.loading = false;
            }
        };

        const loadDashboard = async () => {
            state.loading = true;
            state.error = '';
            state.loadError = false;
            try {
                const response = await colibriAPI().commissions().getFrom('dashboard');
                dashboard.requests = response.data.data.requests;
                dashboard.orders = response.data.data.orders;
                dashboard.offers = response.data.data.offers;
                for (const order of dashboard.orders) {
                    deliveryForms[order.uuid] ||= { message: '', files: '', uploads: [] };
                    reviewForms[order.uuid] ||= { rating: 5, comment: '' };
                    disputeForms[order.uuid] ||= '';
                }
            } catch (error) {
                handleError(error, true);
            } finally {
                state.loading = false;
            }
        };

        const loadDetail = async () => {
            state.loading = true;
            state.error = '';
            state.loadError = false;
            commission.value = null;
            try {
                const response = await colibriAPI().commissions().getFrom(route.params.uuid);
                commission.value = response.data.data;
                if (commission.value.is_owner && commission.value.offers) {
                    for (const offer of commission.value.offers) {
                        offer.creator.id = offer.creator.id || null;
                    }
                }
            } catch (error) {
                handleError(error, true);
            } finally {
                state.loading = false;
            }
        };

        const load = () => {
            state.message = '';
            state.error = '';
            state.loadError = false;
            if (isDashboard.value) return loadDashboard();
            if (isDetail.value) return loadDetail();
            return loadMarket();
        };

        const requireAuth = () => {
            if (authStore.authCheck) return true;
            colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
            return false;
        };

        const openAuthGate = () => requireAuth();

        const createRequest = async () => {
            if (!requireAuth()) return;
            state.saving = true;
            try {
                const payload = {
                    ...requestForm,
                    currency: requestForm.currency.toUpperCase(),
                    budget_min: requestForm.budget_min === '' ? null : Math.round(Number(requestForm.budget_min) * 100),
                    budget_max: requestForm.budget_max === '' ? null : Math.round(Number(requestForm.budget_max) * 100),
                    reference_media: requestForm.reference_media.split('\n').map((link) => link.trim()).filter(Boolean),
                };
                const response = await colibriAPI().commissions().with(payload).sendTo('');
                openRequestForm.value = false;
                state.message = 'Your request is now open to offers.';
                await router.push(`/commissions/${response.data.data.uuid}`);
            } catch (error) {
                handleError(error);
            } finally {
                state.saving = false;
            }
        };

        const cancelRequest = async (item) => {
            try {
                await colibriAPI().commissions().sendTo(`${item.uuid}/cancel`);
                state.message = 'Your request was cancelled.';
                await loadDashboard();
            } catch (error) {
                handleError(error);
            }
        };

        const submitOffer = async () => {
            if (!requireAuth()) return;
            try {
                await colibriAPI().commissions().with({ ...offerForm, price_cents: Math.round(Number(offerForm.price) * 100), currency: commission.value.currency }).sendTo(`${commission.value.uuid}/offers`);
                state.message = 'Your offer has been sent.';
                await loadDetail();
            } catch (error) {
                handleError(error);
            }
        };

        const acceptOffer = async (offer) => {
            if (!requireAuth()) return;
            try {
                const response = await colibriAPI().commissions().sendTo(`offers/${offer.uuid}/accept`);
                const intent = response.data.data.payment_intent;
                if (intent.checkout_url) window.location.assign(intent.checkout_url);
                else if (response.data.data.order) state.message = 'Escrow is funded. The creator can now begin work.';
                else state.message = 'Payment is pending provider confirmation. This page will update after confirmation.';
                if (isDashboard.value) await loadDashboard();
                if (isDetail.value) await loadDetail();
            } catch (error) {
                handleError(error);
            }
        };

        const withdrawDashboardOffer = async (offer) => {
            try {
                await colibriAPI().commissions().sendTo(`offers/${offer.uuid}/withdraw`);
                state.message = 'Your offer was withdrawn.';
                await loadDashboard();
            } catch (error) {
                handleError(error);
            }
        };

        const withdrawOffer = async () => {
            if (!myOffer.value || !requireAuth()) return;
            try {
                await colibriAPI().commissions().sendTo(`offers/${myOffer.value.uuid}/withdraw`);
                state.message = 'Your offer was withdrawn.';
                await loadDetail();
            } catch (error) {
                handleError(error);
            }
        };

        const setDeliveryUploads = (order, event) => {
            deliveryForms[order.uuid].uploads = Array.from(event.target.files || []);
        };

        const deliver = async (order) => {
            const form = deliveryForms[order.uuid];
            try {
                const payload = new FormData();
                payload.append('message', form.message);
                form.files.split('\n').map((link) => link.trim()).filter(Boolean).forEach((link) => payload.append('files[]', link));
                form.uploads.forEach((file) => payload.append('uploads[]', file));
                await colibriAPI().commissions().with(payload).sendTo(`orders/${order.uuid}/deliveries`);
                state.message = 'Delivery submitted. The client has seven days to review it.';
                await loadDashboard();
            } catch (error) {
                handleError(error);
            }
        };

        const acceptDelivery = async (order) => {
            try {
                await colibriAPI().commissions().sendTo(`orders/${order.uuid}/accept`);
                state.message = 'Delivery accepted and escrow released.';
                await loadDashboard();
            } catch (error) {
                handleError(error);
            }
        };

        const openDispute = async (order) => {
            const reason = disputeForms[order.uuid];
            if (!reason || reason.trim().length < 10) {
                state.error = 'Add a dispute reason with at least 10 characters.';
                state.loadError = false;
                return;
            }
            try {
                await colibriAPI().commissions().with({ reason }).sendTo(`orders/${order.uuid}/disputes`);
                state.message = 'The order is frozen while the dispute is reviewed.';
                await loadDashboard();
            } catch (error) {
                handleError(error);
            }
        };

        const review = async (order) => {
            try {
                await colibriAPI().commissions().with(reviewForms[order.uuid]).sendTo(`orders/${order.uuid}/reviews`);
                state.message = 'Your review has been published.';
                await loadDashboard();
            } catch (error) {
                handleError(error);
            }
        };

        const budgetLabel = (item) => {
            const low = item.budget_min === null ? null : money(item.budget_min, item.currency);
            const high = item.budget_max === null ? null : money(item.budget_max, item.currency);
            if (low && high) return `${low} – ${high}`;
            if (high) return `Up to ${high}`;
            if (low) return `From ${low}`;
            return 'Budget open';
        };

        const money = (cents, currency) => `${currency} ${(Number(cents) / 100).toFixed(2)}`;
        const formatDate = (date) => new Date(date).toLocaleDateString();
        const loadMore = () => loadMarket(true);
        watch(() => route.fullPath, load);
        onMounted(load);

        return {
            authStore, state, market, dashboard, commission, openRequestForm, filters, requestForm, offerForm,
            deliveryForms, reviewForms, disputeForms, isDashboard, isDetail, myOffer,
            loadMarket, loadMore, createRequest, cancelRequest, openAuthGate, submitOffer, acceptOffer, withdrawOffer, deliver, acceptDelivery,
            openDispute, review, budgetLabel, money, formatDate, setDeliveryUploads, withdrawDashboardOffer,
        };
    },
});
</script>
