<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * A minimal, admin-only browser and editor for the project's own source files.
 *
 * Everything is confined to the application root (base_path). Dependency,
 * build and version-control folders are never listed, secret files (.env) are
 * never exposed, and only text files below a size cap can be opened in the
 * editor. Every path coming from the request is re-resolved with realpath and
 * checked to still sit inside the project before it is touched.
 */
class FileManagerController extends Controller
{
    /** Directories never listed or entered (relative to the project root). */
    private const HIDDEN_DIRS = [
        'vendor', 'node_modules', '.git', '.github', '.idea', '.vscode',
        'bootstrap/cache', 'storage/framework', 'storage/logs',
        'public/vendor', 'public/build',
    ];

    /** Files never shown — secrets and the like. */
    private const HIDDEN_FILES = [
        '.env', '.env.example', '.env.testing', '.env.backup',
    ];

    /** Extensions that may be opened in the editor. */
    private const EDITABLE = [
        'php', 'js', 'css', 'scss', 'json', 'md', 'txt', 'html', 'htm',
        'xml', 'yml', 'yaml', 'vue', 'ts', 'sql', 'sh', 'env', 'lock',
        'htaccess', 'gitignore', 'webmanifest', 'map', 'csv',
    ];

    /** Largest file the editor will load / save. */
    private const MAX_BYTES = 512 * 1024; // 512 KB

    /** Browse a directory in the project tree. */
    public function index(Request $request)
    {
        $rel = $this->safeDir($request->query('path', ''));
        $abs = base_path($rel);

        $dirs = [];
        foreach (File::directories($abs) as $d) {
            $name = basename($d);
            $childRel = ltrim($rel . '/' . $name, '/');
            if ($this->hiddenDir($childRel)) {
                continue;
            }
            $dirs[] = [
                'name'     => $name,
                'path'     => $childRel,
                'modified' => @filemtime($d) ?: null,
            ];
        }

        $files = [];
        foreach (File::files($abs) as $f) {
            $name = $f->getFilename();
            if (in_array($name, self::HIDDEN_FILES, true)) {
                continue;
            }
            $childRel = ltrim($rel . '/' . $name, '/');
            $files[] = [
                'name'     => $name,
                'path'     => $childRel,
                'size'     => $f->getSize(),
                'ext'      => strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: ltrim($name, '.')),
                'modified' => $f->getMTime() ?: null,
                'editable' => $this->isEditable($name) && $f->getSize() <= self::MAX_BYTES,
            ];
        }

        usort($dirs, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        usort($files, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return view('admin.files.index', [
            'rel'    => $rel,
            'crumbs' => $this->crumbs($rel),
            'dirs'   => $dirs,
            'files'  => $files,
        ]);
    }

    /** Open one file in the editor. */
    public function edit(Request $request)
    {
        $rel = $this->safeFile($request->query('path', ''));

        return view('admin.files.edit', [
            'rel'     => $rel,
            'crumbs'  => $this->crumbs($rel),
            'content' => File::get(base_path($rel)),
            'parent'  => trim(dirname($rel) === '.' ? '' : dirname($rel), '/'),
            'lang'    => $this->language(basename($rel)),
        ]);
    }

    /** Save an edited file back to disk. */
    public function update(Request $request)
    {
        $rel = $this->safeFile($request->input('path', ''));

        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:' . self::MAX_BYTES],
        ]);

        File::put(base_path($rel), $data['content'] ?? '');

        return redirect()
            ->route('admin.files.edit', ['path' => $rel])
            ->with('success', $rel . ' saved.');
    }

    /** Create a new, empty file inside a directory in the project tree. */
    public function storeFile(Request $request)
    {
        $dir  = $this->safeDir($request->input('path', ''));
        $name = $this->safeName($request->input('name', ''));

        abort_unless($this->isEditable($name), 422, 'That file type cannot be created here.');

        $rel = ltrim($dir . '/' . $name, '/');
        $abs = base_path($rel);

        abort_if(file_exists($abs), 422, 'A file or folder with that name already exists.');

        File::put($abs, '');

        return redirect()
            ->route('admin.files.edit', ['path' => $rel])
            ->with('success', $rel . ' created.');
    }

    /** Create a new folder inside a directory in the project tree. */
    public function storeFolder(Request $request)
    {
        $dir  = $this->safeDir($request->input('path', ''));
        $name = $this->safeName($request->input('name', ''));

        $rel = ltrim($dir . '/' . $name, '/');
        $abs = base_path($rel);

        abort_if(file_exists($abs), 422, 'A file or folder with that name already exists.');

        File::makeDirectory($abs);

        return redirect()
            ->route('admin.files.index', ['path' => $dir])
            ->with('success', $rel . ' created.');
    }

    /** Delete the selected files and/or folders. */
    public function destroy(Request $request)
    {
        $dir  = $this->safeDir($request->input('path', ''));
        $rows = (array) $request->input('paths', []);

        $deleted = 0;
        foreach ($rows as $path) {
            $rel = $this->confine($path);

            // Never touch anything outside the folder being viewed, and never a
            // hidden/secret entry — even if the request tries to name one.
            if ($rel === '' || dirname($rel) !== ($dir === '' ? '.' : $dir)) {
                continue;
            }
            if (in_array(basename($rel), self::HIDDEN_FILES, true) || $this->hiddenDir($rel)) {
                continue;
            }

            $abs = base_path($rel);
            if (is_dir($abs)) {
                File::deleteDirectory($abs);
                $deleted++;
            } elseif (is_file($abs)) {
                File::delete($abs);
                $deleted++;
            }
        }

        return redirect()
            ->route('admin.files.index', ['path' => $dir])
            ->with('success', $deleted === 1 ? '1 item deleted.' : $deleted . ' items deleted.');
    }

    // ── Path safety ─────────────────────────────────────────────────────────

    /**
     * Validate a single, new file or folder name — no path separators, no
     * traversal, no leading dot (which would create a hidden entry).
     */
    private function safeName(?string $name): string
    {
        $name = trim((string) $name);

        abort_if($name === '', 422, 'A name is required.');
        abort_if(strlen($name) > 255, 422, 'That name is too long.');
        abort_if((bool) preg_match('#[\\\\/]#', $name), 422, 'A name cannot contain slashes.');
        abort_if(in_array($name, ['.', '..'], true), 422, 'That name is not allowed.');
        abort_if(str_starts_with($name, '.'), 422, 'A name cannot start with a dot.');

        return $name;
    }

    /** Resolve a request path to a directory that provably sits in the project. */
    private function safeDir(?string $path): string
    {
        $rel = $this->confine($path);
        abort_unless(is_dir(base_path($rel)), 404);
        abort_if($this->hiddenDir($rel), 403);

        return $rel;
    }

    /** Resolve a request path to an editable file inside the project. */
    private function safeFile(?string $path): string
    {
        $rel = $this->confine($path);
        $abs = base_path($rel);

        abort_unless(is_file($abs), 404);
        abort_if(in_array(basename($rel), self::HIDDEN_FILES, true), 403);
        abort_if($this->hiddenDir(dirname($rel)), 403);
        abort_unless($this->isEditable(basename($rel)), 403);
        abort_if(filesize($abs) > self::MAX_BYTES, 403, 'File is too large to edit here.');

        return $rel;
    }

    /**
     * Normalise a request path and guarantee it resolves to somewhere inside
     * the project root — the single choke-point against `../` traversal.
     * Returns the project-relative path (with forward slashes).
     */
    private function confine(?string $path): string
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');

        if ($path === '') {
            return '';
        }

        $base   = realpath(base_path());
        $target = realpath(base_path($path));

        abort_if($target === false, 404);

        $baseN   = str_replace('\\', '/', $base);
        $targetN = str_replace('\\', '/', $target);

        abort_unless($targetN === $baseN || str_starts_with($targetN, $baseN . '/'), 403);

        return ltrim(substr($targetN, strlen($baseN)), '/');
    }

    private function hiddenDir(string $rel): bool
    {
        $rel = trim(str_replace('\\', '/', $rel), '/');

        if ($rel === '' || $rel === '.') {
            return false;
        }

        foreach (self::HIDDEN_DIRS as $h) {
            if ($rel === $h || str_starts_with($rel, $h . '/')) {
                return true;
            }
        }

        // Any dot-directory (e.g. .git, .cache) stays out.
        foreach (explode('/', $rel) as $segment) {
            if (Str::startsWith($segment, '.')) {
                return true;
            }
        }

        return false;
    }

    private function isEditable(string $name): bool
    {
        // `.htaccess` / `.gitignore` have no "extension" in the usual sense.
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: ltrim($name, '.'));

        return in_array($ext, self::EDITABLE, true);
    }

    /**
     * The syntax-highlighting language for a filename, matching the tokenizers
     * the editor ships with. Anything unrecognised highlights as plain text.
     */
    private function language(string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: ltrim($name, '.'));

        return match ($ext) {
            'php'                       => 'php',
            'js', 'ts', 'vue', 'map'    => 'js',
            'css', 'scss'               => 'css',
            'html', 'htm', 'xml'        => 'html',
            'json', 'webmanifest', 'lock' => 'json',
            default                     => 'plain',
        };
    }

    /** Breadcrumb trail for a relative path. */
    private function crumbs(string $rel): array
    {
        $crumbs = [];
        $acc = '';
        foreach (array_filter(explode('/', $rel)) as $segment) {
            $acc = ltrim($acc . '/' . $segment, '/');
            $crumbs[] = ['name' => $segment, 'path' => $acc];
        }

        return $crumbs;
    }
}
