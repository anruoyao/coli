# Decisions

## 2026-12-11

- The collections admin surface uses the existing Controller plus Blade MPA pattern with `adminLayout::index`, `x-table`, native GET filters, and `pagination.index`.
- The existing collection domain has `draft`, `published`, and `archived` statuses. Admin rejection stores the reason in `settings` and moves the collection to `archived` rather than introducing a new database enum value.
- Featured placement uses the existing `settings` JSON column with `featured` and `featured_order`, which avoids a schema change while supporting explicit ordering.
- Admin-uploaded covers are processed through `ImageUploadService` and stored as collection-owned `Media` records. Existing user-created covers that reference post media remain supported.
- Collection merge appends unique posts and transfers unique followers to the target. The source collection is soft deleted after its memberships are consolidated.
- Collection exports use a plain protected GET route with `response()->streamDownload()` and a cursor so CSV output does not pass through Livewire.
- Collection actions use the `admin.collections.manage` Gate. The existing admin-area role middleware admits moderators on `admin.collections.*` routes while preserving the existing admin and root access rules for other admin pages.

## 2026-12-12

- Collection API access is exposed through the existing native API client with a `v1/collections` namespace and a small shared composable. The client gains `patchTo` because the collection update endpoint requires PATCH.
- Collection views reuse one shared component set under the SPA kernel. The desktop and mobile apps keep app-specific stores, routes, layouts, and timeline menu integrations while sharing collection presentation and API behavior.
- Collection posts use the backend's compact `CollectionPostResource` in collection-specific grid and list previews. Each preview links to the existing publication route and avoids passing incomplete post resources to `TimelinePublication`.
- Collection detail routes remain guest-allowed so unauthenticated users can see the login-required state. The current authenticated collection API returns that state until a guest collection endpoint is available.
- Profile collections are available as a profile tab and through `/u/:username/collections`, with the same user collection view used by both entry points.

### P0-2 Cosplay backend

- The catalog uses `active`, `inactive`, and `draft`. Public reads expose active entries and use `q` for partial name and slug matches and exact JSON alias matches. Slugs remain reserved after soft deletion and collisions receive numeric suffixes. Character and series detail attributes are cached for ten minutes. Media eligibility, linked series visibility, and follower state are evaluated per request.
- `POST /api/post/editor/create` accepts optional `cosplay` and `PATCH /api/post/editor/{post}` uses the existing post update policy. Omitted cosplay leaves the work as stored, `null` removes it, and an object updates its supplied fields. A linked character's series is inferred, and a conflicting explicit series fails validation. Published post responses expose a work under `relations.cosplay_work` when present.
- Work archives store `event_name` as text and reserve nullable `event_id` for a future event catalog. Credits are objects with a seeded `role` key and either `name` or `user_id`. Active, non-ad posts by active authors appear on work pages. Anonymous readers see non-sensitive posts, and signed-in readers respect blocks in both directions.
- Root, admin, and moderator accounts manage entries under `/api/v1/admin/series` and `/api/v1/admin/characters`. `PATCH /{id}` replaces `aliases` when supplied. `POST /{id}/merge` accepts `target_id`, transfers works and the source name, slug, and aliases, and soft deletes the source. Series merges also transfer characters. Character merges deduplicate followers and apply the target series to moved works when the target has one. Assigning a character to a series also updates its works.
- The forward-only migration seeds six credit roles so post validation works after `migrate --force`. Catalog covers and avatars reference visible, processed images from active, non-sensitive posts by active authors.
- Verification uses the configured MySQL database with rolled-back test transactions because the current database account cannot access the `testing` database. Runtime-only overrides select array cache and sessions and disable request logging for these checks.
