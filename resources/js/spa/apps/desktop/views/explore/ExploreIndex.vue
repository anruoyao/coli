<template>
    <div>
        <RouterLink v-if="$route.name !== 'explore_cosplay'" :to="{ name: 'explore_cosplay' }" class="block border-b border-bord-pr bg-bg-pr px-5 py-3 text-par-m text-brand-900">{{ $t('cosplay.title') }}</RouterLink>
        <RouterView />
    </div>
</template>
