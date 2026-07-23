# Update — 2026-07-22

## Admin: new "SQL" tab (run raw SQL against the database)

A **SQL** section was added to the admin panel to paste and run raw SQL against the
application database.

### Added
- `app/Http/Controllers/Admin/SqlConsoleController.php` — `index` (console) and
  `run` (execute).
- `resources/views/admin/sql/index.blade.php` — editor + result grid.
- `routes/web.php` — `admin.sql.index` (GET) and `admin.sql.run` (POST).
- Sidebar item **SQL** (`bi-database-fill-gear`) and a dashboard tile.

### Behaviour
- **Reads** (`SELECT`/`SHOW`/`DESCRIBE`/`EXPLAIN`/`PRAGMA`/`WITH`) render as a result
  grid (NULLs shown, long values truncated, first 1000 rows).
- **Writes** report the verb and rows affected.
- **Preview (roll back)** checkbox runs a write inside a transaction that is always
  rolled back, so its row count can be measured without committing.
- Errors are caught and shown as the database message, not a stack trace.
- Ctrl/Cmd+Enter runs; Tab inserts a tab.

### Safety note
This is behind the `admin` middleware only. It executes arbitrary SQL, including
`UPDATE`/`DELETE`/`DROP`, with no undo once committed. It is a powerful admin tool —
back up before destructive statements and prefer Preview to check a write first.
