<template>
    <SidebarContainer>
        <template v-slot:sidebarTitle>
            <div class="px-4 mb-4">
                <PageTitle v-bind:hasBack="true" v-bind:backHome="true" v-bind:titleText="$t('labels.messages')"></PageTitle>
            </div>

            <div v-if="! isWSEstablished">
                <WSConnectionAlert></WSConnectionAlert>
            </div>
        </template>

        <template v-slot:sidebarBody>
            <div class="border-b border-b-bord-card mb-4">
                <SolidTabs v-model="state.activeTab" class="w-full" :label="$t('labels.messages')" :options="[
                    { value: 'chats', label: $t('chat.tabs.chats') },
                    { value: 'groups', label: $t('chat.tabs.groups') },
                    { value: 'requests', label: `${$t('chat.tabs.requests')}${requestsCount ? ` (${requestsCount})` : ''}` }
                ]" />
            </div>
            <template v-if="state.activeTab === 'chats' || state.activeTab === 'groups'">
                <ChatsHistory v-bind:historyType="state.activeTab" v-bind:key="state.activeTab"></ChatsHistory>
            </template>
            <template v-else-if="state.activeTab === 'requests'">
                <ChatRequests></ChatRequests>
            </template>
        </template>
    </SidebarContainer>
</template>

<script>
    import { defineComponent, reactive, computed, onMounted } from 'vue';
    import { useInboxStore } from '@D/store/chats/inbox.store.js';

    import PageTitle from '@D/components/layout/PageTitle.vue';
    import SidebarContainer from '@D/components/general/contextual-sidebar/SidebarContainer.vue';
    import WSConnectionAlert from '@D/views/messenger/history/parts/WSConnectionAlert.vue';
    import SolidTabs from '@/kernel/vue/components/design/SolidTabs.vue';
    import ChatsHistory from '@D/views/messenger/history/parts/ChatsHistory.vue';
    import ChatRequests from '@D/views/messenger/history/parts/ChatRequests.vue';

    export default defineComponent({
        setup: function() {

            const inboxStore = useInboxStore();

            onMounted(() => {
                inboxStore.fetchChatRequestsCount();
            });

            return {
                requestsCount: computed(() => {
                    return inboxStore.chatRequestsCount;
                }),
                state: reactive({
                    activeTab: 'chats'
                }),
                isWSEstablished: computed(() => {
                    return (window.ColibriBRConnected !== false);
                }),
            }
        },
        components: {
            PageTitle: PageTitle,
            SidebarContainer: SidebarContainer,
            WSConnectionAlert: WSConnectionAlert,
            SolidTabs: SolidTabs,
            ChatsHistory: ChatsHistory,
            ChatRequests: ChatRequests
        }
    });
</script>
