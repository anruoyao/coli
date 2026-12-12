<template>
    <div class="night-page night-page--desktop">
        <nav class="night-explore-nav" :aria-label="$t('labels.explore')">
            <RouterLink :to="{ name: 'explore_posts' }">{{ $t('labels.posts') }}</RouterLink>
            <RouterLink :to="{ name: 'explore_people' }">{{ $t('labels.people') }}</RouterLink>
        </nav>
        <RouterView />
    </div>
</template>
