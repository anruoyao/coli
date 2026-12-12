import { reactive, onScopeDispose } from 'vue';
import { AxiosAuth } from '@/kernel/services/axios/index.js';

export const labels = window.BackendEmbeds?.events ?? {};
const locale = window.BackendEmbeds?.locale || 'en';
export const timeZone = window.BackendEmbeds?.events_timezone || 'UTC';
const dateFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone });
export const dateTime = value => dateFormat.format(new Date(value));

export function eventRequest(path, config = {}) {
    return AxiosAuth.request({ url: `v1/${path}`, ...config }).then(response => response.data);
}

export function useEventPages(path, select = result => result.data) {
    const state = reactive({ items: [], page: 0, more: false, loading: false, error: false });
    const controller = new AbortController();
    onScopeDispose(() => controller.abort());

    async function load(mode = 'next') {
        if (state.loading || controller.signal.aborted) return;
        const refreshing = mode === 'refresh';
        if (!refreshing) state.error = false;
        state.loading = true;
        const lastPage = refreshing ? Math.max(1, state.page) : state.page + 1;
        const firstPage = refreshing ? 1 : lastPage;
        let items = refreshing ? [] : state.items.slice();
        try {
            for (let page = firstPage; page <= lastPage; page += 1) {
                const result = await eventRequest(path, { params: { page }, signal: controller.signal });
                items = items.concat(select(result));
                if (page === lastPage || !result.more) {
                    state.items = items;
                    state.page = page;
                    state.more = result.more;
                    break;
                }
            }
        } catch (error) {
            if (!refreshing && !controller.signal.aborted) state.error = true;
        } finally {
            state.loading = false;
        }
    }

    return { state, load };
}
