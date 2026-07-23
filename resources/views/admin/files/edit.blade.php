@extends('layouts.admin')
@section('title', 'Edit · ' . basename($rel))

@push('styles')
<style>
    :root { --mono: ui-monospace, SFMono-Regular, "Cascadia Code", "JetBrains Mono", Consolas, "Liberation Mono", monospace; }

    /* ── Editor toolbar ───────────────────────────────────────────────────── */
    .ed-bar {
        background:#fff; border:1px solid #e5e7eb; border-bottom:0;
        border-radius:.75rem .75rem 0 0; padding:.5rem .85rem;
        display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem;
    }
    .ed-file { display:flex; align-items:center; gap:.55rem; min-width:0; }
    .ed-file .fn { font-weight:600; color:#1f2937; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ed-lang {
        font-size:.68rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase;
        padding:.15rem .5rem; border-radius:.4rem; background:#eef2ff; color:#4338ca;
    }
    .ed-stat { font-size:.72rem; color:#9ca3af; font-family:var(--mono); }

    /* ── Editor surface ───────────────────────────────────────────────────── */
    .ed-wrap {
        position:relative; background:#282c34; overflow:hidden;
        border:1px solid #e5e7eb; border-radius:0 0 .75rem .75rem;
        height:calc(100vh - 16.5rem); min-height:24rem;
    }
    .ed-gutter {
        position:absolute; top:0; left:0; bottom:0; width:52px; overflow:hidden;
        background:#21252b; border-right:1px solid #31363f; color:#5c6370;
        text-align:right; box-sizing:border-box;
        padding:12px 10px 0 0; margin:0;
        font-family:var(--mono); font-size:13px; line-height:1.55; white-space:pre; user-select:none;
    }
    .ed-layer {
        position:absolute; inset:0; margin:0; border:0;
        padding:12px 16px 40px 62px; box-sizing:border-box;
        font-family:var(--mono); font-size:13px; line-height:1.55; tab-size:4;
        white-space:pre; overflow:auto;
    }
    .ed-pre  { z-index:1; pointer-events:none; color:#abb2bf; overflow:hidden; }
    .ed-ta   { z-index:2; background:transparent; color:transparent; caret-color:#e5e9f0; resize:none; }
    .ed-ta:focus { outline:none; }
    .ed-ta::selection { background:rgba(97,175,239,.28); }
    .ed-ta::-moz-selection { background:rgba(97,175,239,.28); }
    /* thin dark scrollbars */
    .ed-ta::-webkit-scrollbar { width:12px; height:12px; }
    .ed-ta::-webkit-scrollbar-thumb { background:#3a3f4b; border-radius:8px; border:3px solid #282c34; }
    .ed-ta::-webkit-scrollbar-track { background:transparent; }

    /* ── One-Dark token palette ───────────────────────────────────────────── */
    .tok-comment  { color:#7f848e; font-style:italic; }
    .tok-string   { color:#98c379; }
    .tok-keyword  { color:#c678dd; }
    .tok-number   { color:#d19a66; }
    .tok-function { color:#61afef; }
    .tok-classname{ color:#e5c07b; }
    .tok-variable { color:#e06c75; }
    .tok-operator { color:#56b6c2; }
    .tok-punct    { color:#abb2bf; }
    .tok-phptag   { color:#c678dd; font-weight:600; }
    .tok-atrule   { color:#c678dd; }
    .tok-important{ color:#e06c75; font-weight:600; }
    .tok-hexcolor { color:#56b6c2; }
    .tok-property { color:#e06c75; }
    .tok-tag      { color:#e06c75; }
    .tok-attr     { color:#d19a66; }
    .tok-doctype  { color:#7f848e; }
</style>
@endpush

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <nav class="fm-crumbs d-flex align-items-center flex-wrap" style="gap:.15rem;font-size:.85rem;" aria-label="breadcrumb">
        <a href="{{ route('admin.files.index') }}" class="text-decoration-none text-secondary px-2"><i class="bi bi-house-door-fill"></i></a>
        @foreach($crumbs as $c)
            <i class="bi bi-chevron-right text-black-50" style="font-size:.65rem;"></i>
            @if(!$loop->last)
                <a href="{{ route('admin.files.index', ['path' => $c['path']]) }}" class="text-decoration-none text-secondary px-2">{{ $c['name'] }}</a>
            @else
                <span class="fw-semibold text-dark px-2">{{ $c['name'] }}</span>
            @endif
        @endforeach
    </nav>
    <a href="{{ route('admin.files.index', ['path' => $parent]) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to folder
    </a>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small">
    <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('admin.files.update') }}" id="edForm">
    @csrf
    @method('PUT')
    <input type="hidden" name="path" value="{{ $rel }}">

    <div class="ed-bar">
        <div class="ed-file">
            <i class="bi bi-file-earmark-code text-primary"></i>
            <span class="fn">{{ basename($rel) }}</span>
            <span class="ed-lang">{{ $lang === 'plain' ? 'text' : $lang }}</span>
            <span class="ed-stat d-none d-sm-inline" id="edDirty" title="Unsaved changes" style="color:#f59e0b;">●</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="ed-stat d-none d-md-inline" id="edPos">Ln 1, Col 1</span>
            <span class="ed-stat d-none d-lg-inline" id="edSize"></span>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.files.index', ['path' => $parent]) }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                    <i class="bi bi-save me-1"></i>Save
                </button>
            </div>
        </div>
    </div>

    <div class="ed-wrap" data-lang="{{ $lang }}">
        <div class="ed-gutter" id="edGutter" aria-hidden="true">1</div>
        <pre class="ed-layer ed-pre" id="edPre" aria-hidden="true"><code id="edCode"></code></pre>
        <textarea name="content" id="edTa" class="ed-layer ed-ta" spellcheck="false"
                  autocapitalize="off" autocomplete="off" wrap="off">{{ $content }}</textarea>
    </div>
</form>
@endsection

@push('scripts')
@verbatim
<script>
(function () {
    var wrap   = document.querySelector('.ed-wrap');
    if (!wrap) return;
    var ta     = document.getElementById('edTa');
    var code   = document.getElementById('edCode');
    var pre    = document.getElementById('edPre');
    var gutter = document.getElementById('edGutter');
    var posEl  = document.getElementById('edPos');
    var sizeEl = document.getElementById('edSize');
    var dirtyEl= document.getElementById('edDirty');
    var form   = document.getElementById('edForm');
    var lang   = wrap.getAttribute('data-lang') || 'plain';

    // ── Syntax tokenizers ────────────────────────────────────────────────
    // Each pattern is ONE capturing group with no inner groups, so the group
    // that matched maps 1:1 to a token class.
    var LANGS = {
        php: [
            ['phptag',    '<\\?php|<\\?=|\\?>'],
            ['comment',   '/\\*[\\s\\S]*?\\*/|//[^\\n]*|#[^\\n]*'],
            ['string',    '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\''],
            ['variable',  '\\$[A-Za-z_]\\w*'],
            ['keyword',   '\\b(?:abstract|and|array|as|break|callable|case|catch|class|clone|const|continue|declare|default|do|echo|else|elseif|empty|enddeclare|endforeach|endfor|endif|endswitch|endwhile|enum|extends|final|finally|fn|foreach|for|function|global|goto|if|implements|include_once|include|instanceof|insteadof|interface|isset|list|match|namespace|new|or|print|private|protected|public|readonly|require_once|require|return|static|switch|throw|trait|try|unset|use|var|while|xor|yield|true|false|null|self|parent|void|int|string|bool|float|object|mixed|iterable)\\b'],
            ['function',  '\\b[A-Za-z_]\\w*(?=\\s*\\()'],
            ['classname', '\\b[A-Z]\\w*'],
            ['number',    '\\b\\d[\\d_]*(?:\\.\\d+)?\\b'],
            ['operator',  '[-+*/%=!<>&|.^~?:@]+']
        ],
        js: [
            ['comment',   '/\\*[\\s\\S]*?\\*/|//[^\\n]*'],
            ['string',    '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|`(?:\\\\.|[^`\\\\])*`'],
            ['keyword',   '\\b(?:async|await|break|case|catch|class|const|continue|debugger|default|delete|do|else|export|extends|finally|for|from|function|get|if|import|instanceof|in|let|new|of|return|set|static|super|switch|this|throw|try|typeof|var|void|while|with|yield|true|false|null|undefined|NaN)\\b'],
            ['function',  '\\b[A-Za-z_$][\\w$]*(?=\\s*\\()'],
            ['classname', '\\b[A-Z][\\w$]*'],
            ['number',    '\\b(?:0[xX][0-9a-fA-F]+|\\d[\\d_]*(?:\\.\\d+)?(?:[eE][+-]?\\d+)?)\\b'],
            ['operator',  '=>|[-+*/%=!<>&|?.:]+']
        ],
        css: [
            ['comment',   '/\\*[\\s\\S]*?\\*/'],
            ['string',    '"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\''],
            ['atrule',    '@[\\w-]+'],
            ['important', '!important'],
            ['hexcolor',  '#[0-9a-fA-F]{3,8}\\b'],
            ['property',  '[-A-Za-z]+(?=\\s*:)'],
            ['number',    '-?\\b\\d*\\.?\\d+(?:px|em|rem|%|vh|vw|vmin|vmax|ms|deg|fr|ch|ex|pt|s)?\\b'],
            ['punct',     '[{}();,]']
        ],
        html: [
            ['comment',   '<!--[\\s\\S]*?-->'],
            ['doctype',   '<!(?:DOCTYPE|doctype)[^>]*>'],
            ['string',    '"[^"]*"|\'[^\']*\''],
            ['tag',       '</?[A-Za-z][\\w:-]*|/?>|<'],
            ['attr',      '\\b[A-Za-z_:][\\w:.-]*(?==)']
        ],
        json: [
            ['property',  '"(?:\\\\.|[^"\\\\])*"(?=\\s*:)'],
            ['string',    '"(?:\\\\.|[^"\\\\])*"'],
            ['keyword',   '\\b(?:true|false|null)\\b'],
            ['number',    '-?\\b\\d+(?:\\.\\d+)?(?:[eE][+-]?\\d+)?\\b'],
            ['punct',     '[{}\\[\\]:,]']
        ]
    };

    var reCache = {};
    function regexFor(l) {
        if (reCache[l]) return reCache[l];
        var toks = LANGS[l];
        var src = toks.map(function (t) { return '(' + t[1] + ')'; }).join('|');
        return (reCache[l] = new RegExp(src, 'g'));
    }

    function esc(s) {
        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function highlight(src, l) {
        var toks = LANGS[l];
        if (!toks || src.length > 300000) return esc(src);   // plain for unknown / very large
        var re = regexFor(l), out = '', last = 0, m;
        re.lastIndex = 0;
        while ((m = re.exec(src))) {
            if (m.index > last) out += esc(src.slice(last, m.index));
            var cls = 'punct';
            for (var i = 1; i < m.length; i++) {
                if (m[i] !== undefined) { cls = toks[i - 1][0]; break; }
            }
            out += '<span class="tok-' + cls + '">' + esc(m[0]) + '</span>';
            last = re.lastIndex;
            if (m.index === re.lastIndex) re.lastIndex++;      // guard zero-width
        }
        out += esc(src.slice(last));
        return out;
    }

    // ── Rendering ────────────────────────────────────────────────────────
    var lineCache = 0;
    function paintGutter(text) {
        var n = text.split('\n').length;
        if (n === lineCache) return;
        lineCache = n;
        var s = '';
        for (var i = 1; i <= n; i++) s += i + '\n';
        gutter.textContent = s;
    }

    function sync() {
        pre.scrollTop = ta.scrollTop;
        pre.scrollLeft = ta.scrollLeft;
        gutter.scrollTop = ta.scrollTop;
    }

    function render() {
        var v = ta.value;
        code.innerHTML = highlight(v, lang);
        paintGutter(v);
        sync();
    }

    function caret() {
        var upto = ta.value.slice(0, ta.selectionStart);
        var lines = upto.split('\n');
        posEl.textContent = 'Ln ' + lines.length + ', Col ' + (lines[lines.length - 1].length + 1);
    }

    function fmtSize(n) {
        return n < 1024 ? n + ' B' : (n / 1024).toFixed(1) + ' KB';
    }

    var dirty = false, submitting = false;
    function markDirty() {
        if (!dirty) { dirty = true; dirtyEl.classList.remove('d-none'); }
    }
    dirtyEl.classList.add('d-none');

    // Debounced highlight so big files stay responsive while typing.
    var timer = null;
    ta.addEventListener('input', function () {
        sizeEl.textContent = fmtSize(ta.value.length);
        markDirty();
        clearTimeout(timer);
        timer = setTimeout(render, 40);
    });
    ta.addEventListener('scroll', sync);
    ['keyup', 'click', 'select'].forEach(function (ev) { ta.addEventListener(ev, caret); });

    // Tab inserts a tab (and re-indents / outdents a multi-line selection).
    ta.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab') return;
        e.preventDefault();
        var s = ta.selectionStart, t = ta.selectionEnd, val = ta.value;
        if (s !== t && val.slice(s, t).indexOf('\n') !== -1) {
            // Multi-line: indent or (Shift) outdent each line.
            var ls = val.lastIndexOf('\n', s - 1) + 1;
            var block = val.slice(ls, t);
            var changed;
            if (e.shiftKey) {
                changed = block.replace(/^(\t| {1,4})/gm, '');
            } else {
                changed = block.replace(/^/gm, '\t');
            }
            ta.value = val.slice(0, ls) + changed + val.slice(t);
            ta.selectionStart = ls; ta.selectionEnd = ls + changed.length;
        } else {
            ta.value = val.slice(0, s) + '\t' + val.slice(t);
            ta.selectionStart = ta.selectionEnd = s + 1;
        }
        markDirty();
        render(); caret();
    });

    form.addEventListener('submit', function () { submitting = true; });
    window.addEventListener('beforeunload', function (e) {
        if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
    });

    // Ctrl/Cmd+S saves.
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            e.preventDefault();
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    });

    sizeEl.textContent = fmtSize(ta.value.length);
    render();
    caret();
})();
</script>
@endverbatim
@endpush
