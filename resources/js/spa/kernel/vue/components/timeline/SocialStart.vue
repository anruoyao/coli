<script>
import { h, render } from 'vue';
import FeedPlaceholder from './FeedPlaceholder.vue';
import WorkPlaceholder from '../pages/WorkPlaceholder.vue';

const path = window.location.pathname;
export const socialEntry = /^\/(?:home\/?|explore(?:\/.*)?)?$/.test(path);

const SocialStart = {
    components: { FeedPlaceholder, WorkPlaceholder },
    props: { label: String },
    setup() {
        return {
            explore: path.startsWith('/explore'),
            people: path.startsWith('/explore/people'),
            logo: window.BackendEmbeds?.assets?.logos?.url
        };
    }
};

// Keep the temporary render off the app root so Vue can mount normally after i18n loads.
export function previewSocialStart(root) {
    if (!socialEntry || !root) return;
    const preview = document.createDocumentFragment();
    render(h(SocialStart), preview);
    root.append(preview);
}

export default SocialStart;
</script>

<template>
    <div class="social-start" role="status" aria-busy="true" :aria-label="label">
        <div class="social-start__nav" aria-hidden="true">
            <div class="social-start__bar"><img v-if="logo" :src="logo" alt="" width="28" height="28"></div>
            <div v-for="row in 8" :key="row" class="social-start__item">
                <span class="ds-skeleton ds-skeleton--circle"></span>
                <span class="ds-skeleton"></span>
            </div>
        </div>
        <div class="social-start__rail" aria-hidden="true">
            <div class="social-start__bar"><span class="ds-skeleton"></span></div>
            <span class="ds-skeleton"></span>
            <span v-for="tag in 6" :key="tag" class="ds-skeleton"></span>
        </div>
        <div class="social-start__bar" aria-hidden="true">
            <span class="ds-skeleton"></span>
            <span class="ds-skeleton ds-skeleton--circle"></span>
            <span class="ds-skeleton ds-skeleton--circle"></span>
        </div>
        <section v-if="explore" class="night-explore" aria-hidden="true">
            <div class="social-start__links">
                <span v-for="tab in 3" :key="tab" class="ds-skeleton"></span>
            </div>
            <div class="social-start__tags"><span class="ds-skeleton"></span></div>
            <div class="night-filters ios-explore-filters">
                <span class="ds-skeleton"></span>
                <div v-if="!people" class="social-start__links">
                    <span v-for="type in 6" :key="type" class="ds-skeleton"></span>
                </div>
            </div>
            <template v-if="people">
                <div v-for="row in 8" :key="row" class="social-start__item">
                    <span class="ds-skeleton ds-skeleton--circle"></span>
                    <span class="ds-skeleton"></span>
                </div>
            </template>
            <template v-else>
                <div class="night-results-heading"><span class="ds-skeleton"></span></div>
                <WorkPlaceholder view="grid" />
            </template>
        </section>
        <FeedPlaceholder v-else preview aria-hidden="true" />
        <div class="social-start__tabs" aria-hidden="true">
            <span v-for="tab in 5" :key="tab" class="ds-skeleton ds-skeleton--circle"></span>
        </div>
    </div>
</template>
