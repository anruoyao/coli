export function eventRoutes(layout) {
    return [
        { path: '/events', name: 'events_index', component: () => import('./EventIndex.vue'), meta: { layout, publicEvent: true } },
        { path: '/events/:slug', name: 'event_show', component: () => import('./EventDetail.vue'), meta: { layout, publicEvent: true } },
        { path: '/contests/:slug', name: 'contest_show', component: () => import('./ContestDetail.vue'), meta: { layout, publicEvent: true } }
    ];
}
