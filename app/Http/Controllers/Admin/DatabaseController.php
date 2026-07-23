<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * An admin-only, phpMyAdmin-style browser for the application database.
 *
 * Three things in one place: a persistent list of every table, a paginated
 * Browse / Structure view of any single table, and a raw SQL console. Reads
 * return a result grid; writes report affected rows and can be "previewed"
 * inside a transaction that is always rolled back. Behind the `admin`
 * middleware — deliberately powerful, never reachable by a clinical user.
 *
 * Table names taken from the request are always checked against the real table
 * list before being quoted into a query, so a name can never carry SQL in.
 */
class DatabaseController extends Controller
{
    /** First keywords that only read — everything else is treated as a write. */
    private const READ_KEYWORDS = [
        'select', 'show', 'describe', 'desc', 'explain', 'pragma', 'with',
    ];

    /** Cap on rows rendered by the SQL console, so a huge SELECT cannot flood the page. */
    private const MAX_ROWS = 1000;

    /** Rows per page when browsing a table. */
    private const PER_PAGE = 50;

    /** Overview: every table, plus the SQL console. */
    public function index(Request $request)
    {
        $tables = $this->tablesWithStats();

        return view('admin.database.index', [
            'dbName'    => DB::connection()->getDatabaseName(),
            'driver'    => DB::connection()->getDriverName(),
            'tables'    => $tables,
            'totalSize' => array_sum(array_column($tables, 'size')),
            'totalRows' => array_sum(array_column($tables, 'count')),
            'sql'       => (string) $request->query('sql', ''),
            'preview'   => false,
            'result'    => null,
            'error'     => null,
        ]);
    }

    /** Browse rows or inspect the structure of one table. */
    public function table(Request $request)
    {
        $tables = $this->tableList();
        $name   = (string) $request->query('name', '');
        abort_unless(in_array($name, array_column($tables, 'name'), true), 404);

        $tab   = in_array($request->query('tab'), ['browse', 'structure'], true)
                    ? $request->query('tab') : 'browse';
        $ident = $this->quoteIdent($name);

        $columns = array_map(fn ($r) => (array) $r, DB::select("SHOW FULL COLUMNS FROM {$ident}"));

        $data = [
            'dbName'      => DB::connection()->getDatabaseName(),
            'tables'      => $tables,
            'table'       => $name,
            'tab'         => $tab,
            'columns'     => $columns,
            'columnNames' => array_column($columns, 'Field'),
            'primaryKeys' => array_column(
                array_filter($columns, fn ($c) => $c['Key'] === 'PRI'), 'Field'
            ),
        ];

        if ($tab === 'structure') {
            $data['indexes'] = array_map(fn ($r) => (array) $r, DB::select("SHOW INDEX FROM {$ident}"));
        } else {
            $total   = (int) DB::scalar("SELECT COUNT(*) FROM {$ident}");
            $perPage = self::PER_PAGE;
            $pages   = max(1, (int) ceil($total / $perPage));
            $page    = min(max(1, (int) $request->query('page', 1)), $pages);
            $offset  = ($page - 1) * $perPage;

            $data += [
                'rows'    => array_map(fn ($r) => (array) $r,
                                DB::select("SELECT * FROM {$ident} LIMIT {$perPage} OFFSET {$offset}")),
                'total'   => $total,
                'page'    => $page,
                'pages'   => $pages,
                'perPage' => $perPage,
                'offset'  => $offset,
            ];
        }

        return view('admin.database.table', $data);
    }

    /** Run raw SQL typed into the console and render the result on the overview. */
    public function runSql(Request $request)
    {
        $data = $request->validate([
            'sql' => ['required', 'string'],
        ]);

        $sql     = $data['sql'];
        $preview = $request->boolean('preview');
        $stmt    = rtrim(trim($sql), "; \t\n\r");
        $first   = strtolower(strtok($stmt, " \t\n\r(") ?: '');
        $isRead  = in_array($first, self::READ_KEYWORDS, true);

        $result = null;
        $error  = null;

        try {
            if ($isRead) {
                $rows = array_map(fn ($r) => (array) $r, DB::select($stmt));

                $result = [
                    'type'      => 'rows',
                    'columns'   => $rows ? array_keys($rows[0]) : [],
                    'rows'      => array_slice($rows, 0, self::MAX_ROWS),
                    'total'     => count($rows),
                    'truncated' => count($rows) > self::MAX_ROWS,
                ];
            } else {
                if ($preview) {
                    DB::beginTransaction();
                }

                $affected = DB::affectingStatement($stmt);

                if ($preview) {
                    DB::rollBack();
                }

                $result = [
                    'type'      => 'affected',
                    'affected'  => $affected,
                    'previewed' => $preview,
                    'verb'      => strtoupper($first),
                ];
            }
        } catch (\Throwable $e) {
            if ($preview && !$isRead && DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            $error = $e->getMessage();
        }

        $tables = $this->tablesWithStats();

        return view('admin.database.index', [
            'dbName'    => DB::connection()->getDatabaseName(),
            'driver'    => DB::connection()->getDriverName(),
            'tables'    => $tables,
            'totalSize' => array_sum(array_column($tables, 'size')),
            'totalRows' => array_sum(array_column($tables, 'count')),
            'sql'       => $sql,
            'preview'   => $preview,
            'result'    => $result,
            'error'     => $error,
        ]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Every base table with engine, size and an approximate row count (one query). */
    private function tableList(): array
    {
        $db = DB::connection()->getDatabaseName();

        $rows = DB::select(
            "SELECT TABLE_NAME AS name, ENGINE AS engine,
                    COALESCE(TABLE_ROWS, 0) AS rows_approx,
                    COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) AS size
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME",
            [$db]
        );

        return array_map(fn ($r) => (array) $r, $rows);
    }

    /** The table list plus an exact COUNT(*) per table, for the overview. */
    private function tablesWithStats(): array
    {
        $tables = $this->tableList();

        foreach ($tables as &$t) {
            $t['count'] = (int) DB::scalar("SELECT COUNT(*) FROM {$this->quoteIdent($t['name'])}");
        }

        return $tables;
    }

    /** Backtick-quote a table identifier, refusing anything but plain word chars. */
    private function quoteIdent(string $name): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9_]+$/', $name), 400, 'Invalid table name.');

        return '`' . $name . '`';
    }
}
