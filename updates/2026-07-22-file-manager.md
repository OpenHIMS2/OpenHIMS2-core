# Update — 2026-07-22

## Admin: "System Management" renamed to "File manager" (browse + edit project files)

The admin "System Management" section (previously a "Coming Soon" placeholder) is
now a **File manager** that browses the project tree and edits its text files.

### Changed / added
- `app/Http/Controllers/Admin/FileManagerController.php` — new. `index` (browse a
  directory), `edit` (open a file), `update` (save).
- `resources/views/admin/files/index.blade.php` — new. Folder browser with
  breadcrumbs.
- `resources/views/admin/files/edit.blade.php` — new. Textarea editor (Tab inserts a
  tab; 512 KB cap).
- `routes/web.php` — `admin.files.index` / `admin.files.edit` / `admin.files.update`
  replace the old `admin.system.index`; import swapped to `FileManagerController`.
- `resources/views/layouts/admin.blade.php` — sidebar item renamed to
  **File manager** (`bi-folder-fill`).
- `resources/views/admin/dashboard.blade.php` — dashboard tile renamed.

### Removed
- `app/Http/Controllers/Admin/SystemController.php`
- `resources/views/admin/system/` (the placeholder view)

### Safety
Admin-only (behind the existing `admin` middleware). Everything is confined to the
project root via `realpath`, blocking `../` traversal. Hidden and never editable:
`vendor`, `node_modules`, `.git`, `storage/framework`, `storage/logs`,
`public/vendor`, `public/build`, any dot-directory, and `.env*` files. Only an
allowlist of text extensions can be opened, and files larger than 512 KB are refused.
