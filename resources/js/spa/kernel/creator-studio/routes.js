const pages = [
    ['', 'creator_index', 'overview'],
    ['/content', 'creator_content', 'content'],
    ['/calendar', 'creator_calendar', 'calendar'],
    ['/analytics', 'creator_analytics', 'analytics'],
    ['/earnings', 'creator_earnings', 'earnings'],
    ['/wallet', 'creator_wallet', 'wallet'],
    ['/business', 'creator_business', 'business'],
];

const component = () => import('./CreatorStudioHost.vue');

export const creatorStudioRoutes = layout => pages.map(([path, name, section]) => ({
    path: `/creator${path}`,
    name,
    component,
    meta: { layout, auth: true, creatorStudio: section },
}));
