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

### D-Design · P03 · 2026-12-12

- 方向一「影像档案馆」以大幅作品、细线分区、紫青点缀组织角色与制作档案。
- 方向二「夜间编辑部」以横向专题、紧凑标题、杂志留白突出合集策展。
- 方向三「创作工作台」以分区工具栏、结构化字段、清晰状态突出发布协作。
- 选定「影像档案馆」。复用 P02 的暗色优先 tokens、按钮、输入框、Tab、骨架屏和空态组件，使用真实 API 作品与合集封面，采用小圆角与细线布局。
- Desktop 与 mobile 保留各自入口和现有交互逻辑，共享影像展示、检索与档案组件。以 375px 为移动基线，宽屏增加影像留白和侧栏信息密度。
- 保留已有路由、关注、互动、评论、合集和编辑发布协议。草稿保存使用现有草稿机制，并为当前浏览器补充文字与 cosplay 字段恢复。

- P03 实现以服务端检索支持内容类型、角色、IP 和排序，并将筛选写入 URL。角色作品沿用个人主页分页协议，新增 works Tab。桌面发布沿用弹窗入口，并复用 DsModal 的焦点管理，移动端使用分区发布页。
- 草稿中的文字、cosplay 字段和标记按账号保存在当前浏览器，媒体继续由原有服务端草稿持有。
- 验证发现 P02 已有的 `2026_12_12_000002_add_cosplay_catalog_management` 仍为 pending，已执行其 up 方法，为 catalog 加入已有代码依赖的 SEO、featured_order 和 moderation 字段。
- P03 回归使用现有配置数据库和回滚事务，缓存与 session 仅通过进程环境切换为 array。

## F3/F8 · 2026-12-12

- Post scheduling uses the new `scheduled` status with `scheduled_at`, and scheduled posts remain outside existing public scopes until the minute command transitions them to `active` or `processing_video`.
- The scheduler uses a cache lock plus a row lock and reuses `PostCreatedEvent` after the transition, which keeps publication listeners and tag notifications on the existing path.
- Server drafts use a separate `post_drafts` record keyed per user and editor. The existing localStorage draft remains a fallback while a successful server payload takes priority during restore.
- `Post.media()` orders by the existing `order` column and image uploads assign the next order value. No media grouping table was added because media is already polymorphically owned by a post.
- Image watermark processing is best effort. The existing `ImageUploadService` applies the new `config/media.php` settings and returns to the original upload path when the variant cannot be generated.

## F11 · 2026-12-12

- Search uses per-table FULLTEXT indexes for posts, users, collections, tags, and tag aliases. The posts index uses MySQL's ngram parser only when `SHOW PLUGINS` reports it active and the table accepts it. Other engines and MySQL installations without a usable ngram parser use `normalize_nls()` on the query and case-insensitive `LIKE` matching, which keeps Chinese substring matches available without an external search dependency.
- Search API results share a compact typed resource. Relevance combines text score, interaction counts, and exponential age decay. Page numbers are merged across result types and return `has_more` metadata.
- The public search endpoints retain the existing explore throttle. Public results require active authors and public posts, exclude blocked accounts for signed-in viewers, respect profile search privacy, and only expose published collections visible to the viewer. NSFW posts use the existing age-verification and sensitive-content preference rules.
- The shared `/search` page serves desktop and mobile routes. Mobile uses the flat layout for a full-screen search surface, while the previous Explore route remains available from the search tabs and existing Explore entry points. `DESIGN_BRIEF.md` was absent from the checkout, so the page follows the existing Explore presentation and design tokens.
