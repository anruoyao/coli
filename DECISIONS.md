# Decisions

## 2026-12-11

- The collections admin surface uses the existing Controller plus Blade MPA pattern with `adminLayout::index`, `x-table`, native GET filters, and `pagination.index`.
- The existing collection domain has `draft`, `published`, and `archived` statuses. Admin rejection stores the reason in `settings` and moves the collection to `archived` rather than introducing a new database enum value.
- Featured placement uses the existing `settings` JSON column with `featured` and `featured_order`, which avoids a schema change while supporting explicit ordering.
- Admin-uploaded covers are processed through `ImageUploadService` and stored as collection-owned `Media` records. Existing user-created covers that reference post media remain supported.
- Collection merge appends unique posts and transfers unique followers to the target. The source collection is soft deleted after its memberships are consolidated.
- Collection exports use a plain protected GET route with `response()->streamDownload()` and a cursor so CSV output does not pass through Livewire.
- Collection actions use the `admin.collections.manage` Gate. The existing admin-area role middleware admits moderators on `admin.collections.*` routes while preserving the existing admin and root access rules for other admin pages.
