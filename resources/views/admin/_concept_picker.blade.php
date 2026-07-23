{{--
    Shared type-ahead that binds a free-text input to a standard code.

    The local wording stays editable after a concept is picked — a ward may call
    a drug something the terminology server has never heard of, and forcing them
    to accept the server's wording is how coded fields end up ignored. What
    matters is that the code travels with it.

    Usage:
        <div class="cp-wrap">
            <input class="form-control" data-cp-url="{{ route(...) }}">
            <input type="hidden" name="code">
            <input type="hidden" name="display">
        </div>
        new ConceptPicker(inputEl, { url, codeInput, displayInput, onChange });
--}}

@once
@push('styles')
<style>
    .cp-wrap { position:relative; }
    .cp-dd {
        position:absolute; top:100%; left:0; right:0; z-index:1055;
        background:#fff; border:1px solid #dee2e6; border-radius:.375rem;
        max-height:260px; overflow-y:auto; display:none;
        box-shadow:0 6px 18px rgba(0,0,0,.10); min-width:320px;
    }
    .cp-dd .cp-item { padding:.4rem .65rem; cursor:pointer; font-size:.8rem; display:flex; align-items:center; gap:.5rem; border-bottom:1px solid #f5f5f5; }
    .cp-dd .cp-item:last-child { border-bottom:none; }
    .cp-dd .cp-item:hover, .cp-dd .cp-item.cp-active { background:#eef2ff; }
    .cp-dd .cp-name { flex:1; min-width:0; word-break:break-word; line-height:1.25; }
    .cp-dd .cp-code {
        flex-shrink:0; font-family:ui-monospace,SFMono-Regular,Menlo,monospace;
        font-size:.68rem; background:#eef2ff; color:#4338ca;
        border:1px solid #c7d2fe; border-radius:.25rem; padding:.05rem .3rem;
    }
    .cp-dd .cp-tty { flex-shrink:0; font-size:.6rem; color:#6b7280; text-transform:uppercase; }
    .cp-dd .cp-msg { padding:.5rem .65rem; font-size:.75rem; color:#6b7280; font-style:italic; }

    /* The chip shown once a concept is bound to the input. */
    .cp-chip { display:none; align-items:center; gap:.3rem; margin-top:.25rem; font-size:.7rem; }
    .cp-chip.show { display:inline-flex; }
    .cp-chip .cp-chip-code {
        font-family:ui-monospace,SFMono-Regular,Menlo,monospace;
        background:#dcfce7; color:#166534; border:1px solid #bbf7d0;
        border-radius:.25rem; padding:.05rem .3rem;
    }
    .cp-chip .cp-chip-clear { color:#9ca3af; cursor:pointer; border:none; background:none; padding:0 .1rem; line-height:1; }
    .cp-chip .cp-chip-clear:hover { color:#dc3545; }

    /* Code badges in the saved lists. */
    .code-badge {
        font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:.66rem;
        background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;
        border-radius:.25rem; padding:.05rem .3rem; white-space:nowrap;
    }
    .code-badge.uncoded { background:#fef3c7; color:#92400e; border-color:#fde68a; font-family:inherit; }
</style>
@endpush

@push('scripts')
<script>
/**
 * Binds a text input to a code system lookup.
 *
 * opts: { url, codeInput, displayInput, onChange?, minChars? }
 * The lookup URL is called with ?q=<text> and must return { results: [{code, display, tty?}] }.
 */
class ConceptPicker {
    constructor(input, opts) {
        this.input   = input;
        this.url     = opts.url;
        this.codeEl  = opts.codeInput;
        this.dispEl  = opts.displayInput;
        this.onChange = opts.onChange || (() => {});
        this.minChars = opts.minChars ?? 2;

        this.timer   = null;
        this.items   = [];
        this.active  = -1;

        this.buildDom();
        this.bind();
    }

    buildDom() {
        const wrap = this.input.closest('.cp-wrap');

        this.dd = document.createElement('div');
        this.dd.className = 'cp-dd';
        wrap.appendChild(this.dd);

        this.chip = document.createElement('div');
        this.chip.className = 'cp-chip';
        this.chip.innerHTML =
            '<span class="text-muted">Coded:</span>' +
            '<span class="cp-chip-code"></span>' +
            '<button type="button" class="cp-chip-clear" title="Remove code">&times;</button>';
        wrap.appendChild(this.chip);

        this.chip.querySelector('.cp-chip-clear').addEventListener('click', () => this.clearCode());
    }

    bind() {
        this.input.addEventListener('input', () => {
            // Filling the field on pick fires 'input' so the host page can rerun
            // its own filtering; without this guard that would reopen the dropdown.
            if (this.suppress) return;

            // Editing the text after picking does not drop the code — only an
            // explicit clear does. The code is a claim about meaning, not spelling.
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.search(), 250);
        });

        this.input.addEventListener('keydown', (e) => {
            if (this.dd.style.display !== 'block') return;

            if (e.key === 'ArrowDown')      { e.preventDefault(); this.move(1); }
            else if (e.key === 'ArrowUp')   { e.preventDefault(); this.move(-1); }
            else if (e.key === 'Enter' && this.active >= 0) { e.preventDefault(); this.pick(this.items[this.active]); }
            else if (e.key === 'Escape')    { this.close(); }
        });

        document.addEventListener('click', (e) => {
            if (!this.dd.contains(e.target) && e.target !== this.input) this.close();
        });
    }

    async search() {
        const q = this.input.value.trim();

        if (q.length < this.minChars) return this.close();

        try {
            const res  = await fetch(`${this.url}${this.url.includes('?') ? '&' : '?'}q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return this.showMessage('Lookup unavailable — you can still save without a code.');

            const data = await res.json();
            this.render(data.results || []);
        } catch (err) {
            this.showMessage('Lookup unavailable — you can still save without a code.');
        }
    }

    render(results) {
        this.items  = results;
        this.active = -1;

        if (!results.length) return this.showMessage('No match — saving will leave this uncoded.');

        this.dd.innerHTML = '';

        results.forEach((r, i) => {
            const el = document.createElement('div');
            el.className = 'cp-item';
            el.innerHTML =
                `<span class="cp-name"></span>` +
                (r.tty ? `<span class="cp-tty"></span>` : '') +
                `<span class="cp-code"></span>`;
            el.querySelector('.cp-name').textContent = r.display;
            el.querySelector('.cp-code').textContent = r.code;
            if (r.tty) el.querySelector('.cp-tty').textContent = r.tty;

            el.addEventListener('mousedown', (e) => { e.preventDefault(); this.pick(r); });
            el.addEventListener('mouseenter', () => { this.active = i; this.paint(); });

            this.dd.appendChild(el);
        });

        this.dd.style.display = 'block';
    }

    showMessage(text) {
        this.items = [];
        this.dd.innerHTML = `<div class="cp-msg"></div>`;
        this.dd.querySelector('.cp-msg').textContent = text;
        this.dd.style.display = 'block';
    }

    move(delta) {
        if (!this.items.length) return;
        this.active = (this.active + delta + this.items.length) % this.items.length;
        this.paint();
    }

    paint() {
        this.dd.querySelectorAll('.cp-item').forEach((el, i) =>
            el.classList.toggle('cp-active', i === this.active));
    }

    pick(result) {
        if (!result) return;

        this.suppress = true;
        this.input.value = result.display;
        this.input.dispatchEvent(new Event('input', { bubbles: true }));
        this.suppress = false;

        this.setCode(result.code, result.display);
        this.close();
        this.input.focus();
    }

    setCode(code, display) {
        if (this.codeEl) this.codeEl.value = code;
        if (this.dispEl) this.dispEl.value = display;

        this.chip.querySelector('.cp-chip-code').textContent = code;
        this.chip.classList.add('show');
        this.onChange(code, display);
    }

    clearCode() {
        if (this.codeEl) this.codeEl.value = '';
        if (this.dispEl) this.dispEl.value = '';

        this.chip.classList.remove('show');
        this.onChange(null, null);
    }

    reset() {
        this.input.value = '';
        this.clearCode();
        this.close();
    }

    close() {
        this.dd.style.display = 'none';
        this.active = -1;
    }
}
</script>
@endpush
@endonce
