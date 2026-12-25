# Creator Studio: core API

Base path: `/api/v1/creator/studio`. Requests follow the existing API app-key conventions and require Sanctum authentication. This surface is owner-only, uses the existing timeline throttle, and returns private, `no-store` JSON. Successful responses include `status: "success"` and `code: 200` in addition to the fields below.

| Method and path | Response / behavior |
| --- | --- |
| `GET /summary` | `data: { account: { name, username, avatar_url }, counts: { published, scheduled, drafts, followers }, upcoming, business_enabled }`. Upcoming contains up to four still-scheduled posts in scheduled-time order; overdue posts are marked `due`. Followers count accepted follows, not requests. |
| `GET /library` | `data: StudioItem[]`, `meta: { current_page, last_page, total }`. Query: `stage=all\|published\|scheduled\|drafts`, `sort=recent\|oldest\|views`, optional `q` (up to 120 characters, literal title/caption substring), and `page` (default 1, 20 results per page). Date sorting uses publication time, scheduled post creation time, or latest draft activity; views ties use newest activity first. |
| `GET /calendar` | `data: StudioItem[]`, `meta: { current_page, last_page, total, month, timezone, date, day_counts }`. `month=YYYY-MM` defaults to the current application month (range: 24 months back to 12 ahead). `date=YYYY-MM-DD` optionally filters the agenda within that month. Results sort by event time; page size is 100. `day_counts` is a sparse object for the entire month, unaffected by `date` or `page`. |
| `GET /posts/{post}` | `data: { content }` for an owned active or scheduled post, with the complete editable caption. Unknown, ineligible, and foreign posts return 404. Caption writes use the existing post editor API. |
| `PATCH /posts/{post}/schedule` | `{ scheduled_at: "2026-12-20T08:00:00+08:00" }` → `data: StudioItem`. The timestamp must include an offset and be in the future, at most one year ahead. Only an already scheduled post may be rescheduled by this endpoint. An owned post that is no longer scheduled returns 422. Drafts must go through the composer and its existing validation. |
| `GET /business` | `data: { enabled, account, settings_href, tools }`. `account` is null or `{ name, status }` (`unverified`, `pending`, `verified`). Each tool contains `{ key, href, create_href, counts, recent }`. `counts` is null or `{ total, active }`, with `total` excluding drafts as in the existing management lists; recent contains up to three `{ id, title, status, href }` rows. Tools use existing business routes and respect the business and individual feature flags. Wallet, notifications, and settings are links without counts. Settings remains available for imported users without a business record (read-only request; creation requires explicit editor submission). No address, tax, or billing data is returned. |

## Creator wallet and reward endpoints

These routes are under `/api/v1/creator/...`, not under `/api/v1/creator/studio`. They require Sanctum authentication; wallet requests additionally require an author account and the creator-wallet feature to be enabled. A reward list is scoped to the authenticated user.

| Method and path | Response / behavior |
| --- | --- |
| `GET /api/v1/creator/wallet?page=1` | Wallet summary, withdrawal limits/methods, latest 20 wallet transactions, 10 new withdrawal records per page, and latest legacy withdrawal history. New withdrawals are available only for a CNY wallet. |
| `POST /api/v1/creator/wallet/withdrawals` | Multipart form submission for a CNY manual withdrawal request; returns the new withdrawal resource with HTTP 201. |
| `GET /api/v1/creator/rewards?page=1` | Current user's platform post rewards, 20 per page, plus paid total in CNY fen. |

`GET /api/v1/creator/wallet` returns `data: { currency, balance, withdrawal, withdrawals, transactions, legacy_withdrawals }` and `meta.withdrawals: { current_page, last_page, total, per_page }`. `balance`, withdrawal amounts, and configured min/max are decimal CNY strings; default min/max are `10.00` and `50000.00`, with default fee `0%`. `withdrawal` contains `{ available, unavailable_reason, minimum, maximum, fee_percent, methods }`; the available method IDs are `wechat_qr`, `alipay_qr`, and `alipay_account`. `unavailable_reason` may be `wallet_missing`, `legacy_wallet_currency`, or null. New withdrawal items contain `{ id, amount, fee, to_pay, currency, method, status, rejection_reason, created_at, reviewed_at, paid_at }`. Legacy rows are read-only history and are not redenominated.

Submit `POST /api/v1/creator/wallet/withdrawals` as `multipart/form-data` with:

| Field | Requirement |
| --- | --- |
| `amount` | Required positive decimal CNY string with at most two fractional digits, within configured limits and current wallet balance. |
| `method` | Required: `wechat_qr`, `alipay_qr`, or `alipay_account`. |
| `wechat_account` | Required for `wechat_qr`, up to 190 characters. |
| `alipay_account` | Required for `alipay_account`, up to 190 characters. |
| `alipay_real_name` | Required for `alipay_account`, up to 100 characters. |
| `qr_code` | Required for `wechat_qr` and `alipay_qr`; JPG/JPEG/PNG/WebP image, up to 5 MB, dimensions 128–4096 px in each direction. |

There can be only one pending creator withdrawal per user; an outstanding legacy cashout also blocks a new request. On submission the amount is reserved from the CNY wallet. Finance administrators review and pay off-platform, then record a payment reference and mark it paid; rejecting it returns funds to the wallet. This is a manual payout workflow, not an automated transfer integration. With `ADMIN_DUAL_REVIEW=true`, a first finance administrator submits the decision for review and the withdrawal remains pending/reserved; a different finance administrator must approve it before the decision is applied. Rejecting the review leaves the withdrawal pending and its funds reserved.

`GET /api/v1/creator/rewards` returns `data: { totals: { paid_minor, currency: "CNY" }, items, pagination }`. Each item contains `{ id, title, amount_minor, currency, reason, status, post, created_at, paid_at }`; `amount_minor` and `paid_minor` are integer fen, and `post` is null or `{ title, url }`. Rewards are platform work incentives and remain separate from gift/membership earnings. Admin post-detail forms enter reward amounts as decimal CNY yuan (up to two decimal places); storage and this response use integer fen. Paying a pending draft credits the author's CNY wallet once. Requested in-app/email notification is queued after payment commits; notification retries do not pay the reward again.

## Item shape

`{ id, kind, title, excerpt, type, date, timestamp, scheduled_at, hash_id, draft_key, draft_source, media_count, views, likes, comments, url, can_edit, can_resume, can_reschedule, can_cancel, can_publish, due }`

- `kind` is `published`, `scheduled`, or `draft`. Publication dates use `published_at` or legacy `created_at`; scheduled dates use `scheduled_at`; drafts use last server-side update. `date` is a civil `YYYY-MM-DD` in the application time zone. Timestamps are ISO 8601 with explicit offset when known. Removed posts, processing posts, and ad shadows are not included. Legacy published rows have no public action when they are not on the active publication surface.
- Numeric `id` values represent posts. String `draft-{id}` values represent standalone server autosaves; those have no public URL or hash. An autosave attached to a draft post is folded into that row. Autosaves still attached to non-draft posts are ignored. Browser-only drafts are not visible to the server.
- `draft_source` is `composer`, `cloud`, or null. `can_resume` describes the existing composer's current draft; there is no arbitrary-draft restore or publication operation. `title` is nullable and `excerpt` is a shortened plain-text preview, not the original caption. `likes` counts heart reactions only.
- Publish and cancel use the existing `/api/v1/creator/posts/{post}/publish-now` and `/cancel-schedule` endpoints. Schedule changes, cancel, and publishing recheck state under a row lock. A worker also rechecks whether the post is still due before publishing it.

Core feature tests use transactions against an isolated pre-migrated test database; see [`../TESTING.md`](../TESTING.md) before running `vendor/bin/phpunit tests/Feature/CreatorStudio/CreatorStudioTest.php`.
