import { AxiosAuth } from '@/kernel/services/axios/index.js';
import { defineStore } from 'pinia';
import { useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { useAuthStore } from '@M/store/auth/auth.store.js';

const useAppStore = defineStore('mobile_app_store', {
    state: () => {
        return {
            appData: null,
            // 全局维护模式（SPA 实时遮罩）：由公共频道 main.command 指令驱动
            maintenance: {
                on: false,
                message: '',
                until: ''
            },
            // 账号封禁/停用（SPA 实时封禁页）：由用户私有频道 main.command 指令驱动
            userStatus: {
                status: '', // blocked / suspended / ''（正常）
                reason: ''
            }
        };
    },
    actions: {
        bootstrapApplication: async function() {
            let state = this;

            const authStore = useAuthStore();

            const router = useRouter();

            authStore.beginInitialization();

            try {
                await fetch('/sanctum/csrf-cookie', {
                    method: 'GET',
                    credentials: 'include'
                });

                // 统一走访客 bootstrap（公开只读，不产生 401）：
                // - 未登录：auth.user=null + 访客能力矩阵（访客模式由开关决定）；
                // - 已登录（session）：返回当前用户，直接进入完整模式。
                const bootstrap = window.BackendEmbeds?.public_events_only
                    ? AxiosAuth.get('v1/events/bootstrap')
                    : colibriAPI().guest().getFrom('bootstrap');
                const response = await bootstrap;
                const payload = response.data.data;

                state.appData = payload;

                authStore.setUser(payload.auth.user);
                authStore.setGuestBootstrap(payload.guest);
            } catch {
                // Do not await this navigation: its guard can be waiting for this bootstrap.
                void router.push({ name: 'bootstrap_error' });
            } finally {
                authStore.finishInitialization();
            }
        },
        setMaintenance: function(payload) {
            this.maintenance.on = payload.on === true;
            this.maintenance.message = payload.message ?? '';
            this.maintenance.until = payload.until ?? '';
        },
        setUserStatus: function(payload) {
            this.userStatus.status = payload.status ?? '';
            this.userStatus.reason = payload.reason ?? '';
        }
    }
});

export { useAppStore };
