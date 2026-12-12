# Frontend auth and account-page redesign

Completed on December 12, 2026 on `night/fe-auth`.

## Pages and implementation

| Area | Entry points | Layout and controls |
| --- | --- | --- |
| Authentication | `/auth/login`, `/auth/signup`, `/auth/forgot-password`, `/auth/reset-password/{token}` and confirmation pages | Responsive two-column brand story with a GlassCard form, GlassInput fields, GlassButton submissions, inline Livewire errors and a GlassToaster. Social providers share one button style. Existing Livewire fields, validation and redirects remain wired to the same component properties. |
| Age confirmation | `/age-gate` | Centered responsive GlassDialog with an age confirmation GlassCheckbox, a disabled-until-confirmed GlassButton and a return link. The native POST form remains available if the enhancement script fails. |
| DMCA | `/dmca` | GlassAccordion explains the filing steps. The real submission form uses GlassInput controls and GlassSlideToConfirm. A second confirmation action keeps the form usable without JavaScript. Success and validation responses retain their server feedback. |
| Settings | Desktop and mobile `/settings` routes | Shared settings navigation, solid form surfaces, GlassSwitch controls, GlassSelect privacy options, GlassButtonGroup theme and language selection, GlassSlider content preference, GlassDialog account and session confirmations and GlassToaster feedback. The content preference is stored as the existing boolean, so its slider has two positions. Existing settings and API endpoints are retained. |
| Notifications | Desktop and mobile notification bell plus `/notifications` | Shared GlassTabs filter the feed into all, mentions, following and system notifications. The following and system tabs filter the existing all feed locally, while mentions uses its existing API endpoint. Groups keep unread status and date sections. Mobile rows use GlassSwipeList for read and delete actions, with skeleton, retry and empty states. Existing read and delete APIs remain in use. |

The page styling follows shared design tokens, defaults to dark mode, supports light mode, keeps interactive targets at least 44px and reduces motion when the user requests it. Settings and notification content uses solid surfaces for reading, with glass reserved for navigation, dialogs and controls.

## Verification

- `npx vite build` completed successfully.
- `artisan view:cache` completed successfully with compiled views directed to a temporary test directory.
- Build manifest entries and emitted chunks exist for the MPA authentication bundle, both settings entry views and both notification-center components.
- Browser checks covered desktop dark mode and mobile light mode with reduced motion. Login step advancement and validation, age-gate confirmation submission, DMCA slider submission, notification filtering/read/delete, settings form updates, settings dialogs and page overflow were exercised with mocked API responses.
- No browser JavaScript exceptions occurred in the redesigned routes.
