<template>
    <div ref="host" class="react-marketplace-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import MarketplacePage from './MarketplacePage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const router = useRouter();
const { t, locale } = useI18n({ useScope: 'global' });
const isChinese = () => locale.value.startsWith('zh');

watchEffect(() => {
    if (!root.value || !host.value) return;

    root.value.render(createElement(MarketplacePage, {
        navigate: location => router.push(location),
        labels: {
            title: t('market.market_title'),
            eyebrow: isChinese() ? '精选商品' : 'CURATED MARKET',
            subtitle: isChinese() ? '在清晰、克制的空间里发现值得购买的东西。' : 'Discover useful things in a calm, considered space.',
            marketplace: t('labels.marketplace'),
            forYou: t('labels.for_you'),
            categories: isChinese() ? '商品分类' : 'Product categories',
            search: t('labels.search'),
            searchPlaceholder: t('market.search_product_placeholder'),
            clearSearch: isChinese() ? '清除搜索' : 'Clear search',
            filters: t('labels.filters'),
            filterTitle: t('market.product_filter_label'),
            filterDescription: isChinese() ? '把结果收敛到更适合你的商品。' : 'Narrow the catalogue to what fits.',
            price: t('market.filter.price'),
            priceFrom: t('market.filter.price_from'),
            priceTo: t('market.filter.price_to'),
            currency: t('market.filter.currency'),
            condition: t('market.filter.condition'),
            discount: t('market.filter.discount'),
            discountCaption: t('market.filter.discount_caption'),
            discountLabel: t('market.filter.discount_label'),
            rating: t('market.filter.rating'),
            ratingCaption: t('market.filter.rating_caption'),
            ratingLabel: t('market.filter.rating_label'),
            store: t('market.filter.store'),
            storeCaption: t('market.filter.store_caption'),
            storeLabel: t('market.filter.store_label'),
            type: t('market.filter.type'),
            apply: t('market.apply_filters'),
            reset: t('market.reset_filters'),
            saved: t('market.nav_menu.bookmarks.title'),
            create: t('market.nav_menu.create_product.title'),
            loading: t('labels.loading'),
            retry: t('pages.retry'),
            retryCategories: isChinese() ? '重新加载分类' : 'Reload categories',
            curated: isChinese() ? '为你整理' : 'Curated for you',
            filtered: isChinese() ? '已按筛选整理' : 'Filtered view',
            end: isChinese() ? '已经到底了' : 'You have reached the end',
            loadError: isChinese() ? '商品暂时无法加载' : 'Products could not be loaded',
            loadErrorDescription: isChinese() ? '请检查网络后重试，筛选条件不会丢失。' : 'Check your connection and try again. Your filters are kept.',
            noProducts: t('empty_state.empty'),
            noProductsDescription: isChinese() ? '新的商品会出现在这里。' : 'New products will appear here.',
            noFilteredProducts: t('empty_state.market.filter'),
            noFilteredProductsDescription: isChinese() ? '试试减少筛选条件或换一个关键词。' : 'Try fewer filters or a different search.',
            outOfStock: t('market.out_of_stock'),
            untitledProduct: isChinese() ? '未命名产品' : 'Untitled product',
            unknownSeller: isChinese() ? '未知卖家' : 'Unknown seller',
            verified: isChinese() ? '已认证卖家' : 'Verified seller',
        },
    }));
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
