<template>
    <div ref="host"></div>
    <Teleport v-if="activeChat" to="body">
        <PrimaryTransition>
            <ChatLauncher
                :user-id="activeChat.userId"
                :payload="{ type: 'product', id: activeChat.productId }"
                @close="chat = null"
            />
        </PrimaryTransition>
    </Teleport>
</template>

<script setup>
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import ProductDetailPage from './ProductDetailPage.tsx';
import SavedProductsPage from './SavedProductsPage.tsx';
import './marketplace-content.css';

defineOptions({ inheritAttrs: false });

const ChatLauncher = defineAsyncComponent(() => import('@D/components/inter-ui/chat/ChatLauncher.vue'));
const host = shallowRef(null);
const root = shallowRef(null);
const chat = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });
const activeChat = computed(() => {
    const target = chat.value;
    return target && route.name === 'marketplace_show'
        && route.params.product_id === target.hash && auth.userData?.id === target.viewerId
        ? target
        : null;
});

const labels = {
    zh: { save: '收藏商品', unsave: '取消收藏', views: '次浏览', openPhotos: '查看商品图片', photo: number => `图片 ${number}`, verified: '已认证卖家' },
    ja: { save: '商品を保存', unsave: '保存を解除', views: '回表示', openPhotos: '商品画像を表示', photo: number => `画像 ${number}`, verified: '認証済みの出品者' },
    en: { save: 'Save product', unsave: 'Remove saved product', views: 'views', openPhotos: 'Open product photos', photo: number => `Photo ${number}`, verified: 'Verified seller' },
};

const requestAuth = () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
const notFound = productId => {
    if (route.name === 'marketplace_show' && route.params.product_id === productId) {
        return router.push({ name: 'error_404' });
    }
};

watchEffect(() => {
    if (!root.value) return;
    const name = route.name;
    if (name !== 'marketplace_show' && name !== 'saved_products') {
        root.value.render(null);
        return;
    }
    const productId = String(route.params.product_id || '');
    const viewerId = auth.userData?.id;
    const common = {
        key: JSON.stringify([name, productId, auth.authCheck, viewerId]),
        authenticated: auth.authCheck,
        t,
        labels: labels[locale.value.split('-')[0]] || labels.en,
        href: to => router.resolve(to).href,
        navigate: to => router.push(to),
        back: () => window.history.state?.back ? router.back() : router.push({ name: 'marketplace_index' }),
        hasStoreRoute: router.hasRoute('market_store_page'),
        requestAuth,
    };

    if (name === 'saved_products') {
        root.value.render(createElement(SavedProductsPage, common));
        return;
    }
    root.value.render(createElement(ProductDetailPage, {
        ...common,
        productId,
        notFound,
        askSeller: (userId, id) => {
            if (!auth.authCheck) requestAuth();
            else chat.value = { userId, productId: id, hash: productId, viewerId };
        },
        openLightbox: album => lightbox.add(album),
        notify: (kind, message) => {
            if (kind === 'error') window.toastError?.(message);
            else window.toastSuccess?.(message);
        },
    }));
});

watchEffect(() => {
    if (chat.value && !activeChat.value) chat.value = null;
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
