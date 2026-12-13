<template>
    <aside ref="sidebar" class="ios-desktop-sidebar fixed left-0 top-0 bottom-0 sticky-bar-bottom-offset z-50"
        :class="{ 'sidebar-expanded': expanded }" v-outside-click="collapse" @keydown.esc="closeMenu">
        <div class="flex w-page-offset h-full">
            <ApplicationActionBar></ApplicationActionBar>
            <div class="flex-1 h-full shrink-0">
                <div class="ios-desktop-sidebar__inner">
                    <div v-glass="{ live: true, blur: 12, swell: false, pull: false }" class="glass-nav-material" aria-hidden="true"></div>
                    <div class="ios-desktop-sidebar__brand">
                        <div class="flex items-center gap-2">
                            <div class="block">
                                <RouterLink v-bind:to="{ name: 'home_index' }">
                                    <img class="h-7" v-bind:src="$embedder('assets.logos.url')" :alt="$config('app.name')">
                                </RouterLink>
                            </div>
                        </div>
                    </div>
                    <div class="ios-desktop-sidebar__nav">
                        <ApplicationNavbar :expanded="expanded" @toggle="expanded = !expanded" />
                    </div>
                    <div class="ios-desktop-sidebar__bottom mt-auto mb-4">
                        <SidebarUserCard />
                        <ApplicationFooter></ApplicationFooter>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</template>

<script>
    import { defineComponent, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';

    import ApplicationNavbar from '@D/components/layout/ApplicationNavbar.vue';
    import ApplicationActionBar from '@D/components/layout/parts/navbar/ApplicationActionBar.vue';
    import ApplicationFooter from '@D/components/layout/ApplicationFooter.vue';
    import SidebarUserCard from '@D/components/layout/SidebarUserCard.vue';

    export default defineComponent({
        setup() {
            const route = useRoute();
            const expanded = ref(false);
            const sidebar = ref(null);
            const collapse = () => { expanded.value = false; };
            watch(() => route.fullPath, collapse);
            function closeMenu() {
                if (!expanded.value) return;
                collapse();
                sidebar.value.querySelector('.compact-navigation [aria-expanded]')?.focus();
            }
            return { expanded, sidebar, collapse, closeMenu };
        },
        components: {
            ApplicationNavbar: ApplicationNavbar,
            ApplicationActionBar: ApplicationActionBar,
            ApplicationFooter: ApplicationFooter,
            SidebarUserCard: SidebarUserCard
        }
    });
</script>
