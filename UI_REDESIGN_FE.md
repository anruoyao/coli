# Frontend iOS Liquid Glass Redesign

## Scope

- Reworked the desktop SPA shell with a frosted sidebar, shared search and notification bar, centered content area, and a recommendation and trending-tag rail.
- Reworked the mobile SPA shell with a safe-area-aware header and five-tab navigation for Home, Explore, Create, Search, and Profile.
- Updated the timeline composer and feed hierarchy, Explore filters and result views, post reading layout, Search controls and grouped results, and the mobile post editor.
- Reused the installed Liquid Glass Vue components where they fit the existing state and API flows. Added in-view mounting for editor glass controls and retained CSS surfaces for dense content.
- Imported the shared design tokens through `resources/css/design/ios.css`. The desktop and mobile application entry points each retain one Liquid Glass stylesheet import.

## Verification

- `npx vite build` passed.
- The Vite manifest contains route components for `/`, `/explore`, `/search`, `/publication/:hash_id`, and `/new/post`.
- `git diff --check` passed.
