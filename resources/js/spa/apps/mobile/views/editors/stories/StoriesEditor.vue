<script setup>
import { ref } from 'vue';
import { onBeforeRouteLeave, useRouter } from 'vue-router';
import StoryComposer from '@/kernel/vue/components/stories/StoryComposer.vue';
import ComposerToolbar from '@M/views/editors/parts/ComposerToolbar.vue';
import { useStoriesEditorStore } from '@M/store/stories/editor.store.js';
import { useAuthStore } from '@M/store/auth/auth.store.js';

const router = useRouter();
const editorStore = useStoriesEditorStore();
const authStore = useAuthStore();
const isBusy = ref(false);

onBeforeRouteLeave(() => !isBusy.value);

function leaveEditor() {
    if (window.history.state?.back) router.back();
    else router.replace({ name: 'home_index' });
}
</script>

<template>
    <main class="mobile-composer mobile-story-composer">
        <ComposerToolbar :title="$t('story.create_title')" :disabled="isBusy" @close="leaveEditor" />
        <StoryComposer :editor-store="editorStore" :user-data="authStore.userData || {}"
            @busy-change="isBusy = $event" @published="leaveEditor" />
    </main>
</template>

<style src="../parts/mobile-composer.css"></style>

<style>
.mobile-story-composer .story-composer__workspace {
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    overscroll-behavior: contain;
}

.mobile-story-composer .story-composer__preview-pane {
    flex: none;
    min-height: 0;
    padding: .85rem 1rem 1rem;
    border-inline-end: 0;
    border-bottom: 1px solid var(--ds-border);
}

.mobile-story-composer .story-composer__portrait {
    height: clamp(14rem, 39dvh, 21rem);
}

.mobile-story-composer .story-composer__editor-pane {
    flex: none;
    grid-template-rows: auto auto auto auto;
    width: min(100%, 38rem);
    margin-inline: auto;
    padding: 1rem 1rem calc(1rem + env(safe-area-inset-bottom, 0px));
}

.mobile-story-composer .story-composer__caption {
    min-height: 0;
}

.mobile-story-composer .story-composer__caption-field :is(textarea, button) {
    font-size: 1rem;
}

.mobile-story-composer .story-composer__emoji-button,
.mobile-story-composer .story-composer__remove-media {
    min-width: 44px;
    min-height: 44px;
}

@media (pointer: coarse) {
    .mobile-story-composer .story-composer__drop-description { display: none; }
}
</style>
