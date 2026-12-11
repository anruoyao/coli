<script setup>
import SidedContentLayout from '@D/components/layout/SidedContentLayout.vue';
import TimelineContainer from '@D/components/layout/TimelineContainer.vue';
import FollowRecommendationList from '@D/components/recommend/follow/list/FollowRecommendationList.vue';
import AdGridItem from '@D/components/ads/AdGridItem.vue';
import ExploreResults from '@/kernel/vue/components/pages/ExploreResults.vue';
</script>

<template>
    <SidedContentLayout>
        <template #content><TimelineContainer><ExploreResults /></TimelineContainer></template>
        <template #sidebar><FollowRecommendationList /><AdGridItem /></template>
    </SidedContentLayout>
</template>
