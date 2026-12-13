<template>
    <div class="sidebar-more relative cursor-pointer leading-none" @keydown.esc.stop="state.mainMenu.close(); $refs.trigger.focus()">
        <button ref="trigger" type="button" class="flex w-full items-center text-lab-pr2" :aria-expanded="state.mainMenu.status" :aria-label="$t('labels.more')" @click.stop="state.mainMenu.toggle">
            <span class="size-icon-normal shrink-0">
                <SvgIcon name="dots-horizontal" type="solid"></SvgIcon>
            </span>
            <span class="text-par-l ml-3">
                {{ $t('labels.more') }}
            </span>
        </button>

        <div v-if="state.mainMenu.status" v-on:click.stop="state.mainMenu.close" v-outside-click="state.mainMenu.close" class="absolute top-full left-6 z-50">
            <DropdownMenu>
                <!-- 访客：仅登录 / 注册 -->
                <template v-if="authStore.isGuest">
                    <a href="/auth/login" class="block"><DropdownMenuItem iconName="log-in-02" :textLabel="$t('buttons.login')" /></a>
                    <a href="/auth/signup" class="block"><DropdownMenuItem iconName="user-plus-01" :textLabel="$t('buttons.signup')" /></a>
                </template>

                <template v-else>
                    <template v-if="canAccessAdminPanel">
                        <a v-bind:href="adminPanelUrl" target="_blank">
                            <DropdownMenuItem iconName="shield-02" v-bind:textLabel="$t('labels.admin_panel')"></DropdownMenuItem>
                        </a>
                        <Border/>
                    </template>
                    <RouterLink v-bind:to="{ name: 'settings_index' }" class="block w-full">
                        <DropdownMenuItem iconName="settings-01" v-bind:textLabel="$t('labels.account_settings')"></DropdownMenuItem>
                    </RouterLink>
                    <RouterLink v-if="$config('features.wallet.enabled')" v-bind:to="{ name: 'wallet_index' }" class="block w-full">
                        <DropdownMenuItem iconName="wallet-02" iconType="line" v-bind:textLabel="$t('labels.wallet')"></DropdownMenuItem>
                    </RouterLink>
                    <Border/>
                    <button type="button" class="w-full text-left" @click="logoutUser"><DropdownMenuItem itemColor="text-red-900" iconName="log-out-01" :textLabel="$t('labels.logout')" /></button>
                </template>
            </DropdownMenu>
        </div>
    </div>
</template>
<script>
    import { defineComponent, computed, reactive } from 'vue';
    import { useRouter } from 'vue-router';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useMenu } from '@/kernel/vue/composables/menu/index.js';

    import DropdownButton from '@D/components/general/dropdowns/parts/DropdownButton.vue';
    import DropdownMenu from '@D/components/general/dropdowns/parts/DropdownMenu.vue';
    import DropdownMenuItem from '@D/components/general/dropdowns/parts/DropdownMenuItem.vue';

    export default defineComponent({
        setup: function(props) {
            const Router = useRouter();
            const authStore = useAuthStore();
            const state = reactive({
                mainMenu: useMenu()
            });

            return {
                authStore: authStore,
                canAccessAdminPanel: computed(() => {
                    return authStore.userData.meta.is_admin || authStore.userData.meta.is_root;
                }),
                adminPanelUrl: computed(() => {
                    return authStore.userData.meta.admin.url;
                }),
                logoutUser: async () => {
                    await authStore.logoutUser();

                    window.location.href = embedder('routes.user_auth_index');
                },
                state: state
            }
        },
        components: {
            DropdownButton: DropdownButton,
            DropdownMenu: DropdownMenu,
            DropdownMenuItem: DropdownMenuItem
        }
    });
</script>
