<style>
    /* ── Ortho theme: indigo ───────────────────────────────────────────────── */
    :root { --c:#4f46e5; --c-light:#eef2ff; --c-mid:#c7d2fe; --c-dark:#4338ca; }

    .role-banner {
        background: linear-gradient(135deg, #4338ca 0%, #4f46e5 55%, #818cf8 100%);
        border-radius: 1rem; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
        position: relative; overflow: hidden;
    }
    .role-banner::before {
        content:''; position:absolute; top:-40%; right:-3%;
        width:260px; height:260px; background:rgba(255,255,255,.07); border-radius:50%;
    }
    .role-banner::after {
        content:''; position:absolute; bottom:-50%; right:12%;
        width:160px; height:160px; background:rgba(255,255,255,.05); border-radius:50%;
    }

    /* Back arrow inside the role banner */
    .banner-back {
        width:2.75rem; height:2.75rem; text-decoration:none;
        background:rgba(255,255,255,.18); backdrop-filter:blur(4px);
        transition:background .15s;
    }
    .banner-back:hover { background:rgba(255,255,255,.32); color:#fff; }

    .ortho-card { border-radius:.875rem !important; border:1px solid #f1f5f9 !important;
                  box-shadow:0 1px 4px rgba(0,0,0,.06), 0 6px 20px rgba(0,0,0,.04) !important; }
    .ortho-card-header { background:#f8f9ff !important; border-bottom:1px solid #e0e7ff !important;
                         border-radius:.875rem .875rem 0 0 !important; }

    .search-wrap .input-group-text { background:#fff; border-color:#e2e8f0; }
    .search-wrap .form-control { border-color:#e2e8f0; }
    .search-wrap .form-control:focus { border-color:var(--c); box-shadow:0 0 0 .2rem rgba(79,70,229,.15); }
    .filter-row .form-select { font-size:.82rem; border-color:#e2e8f0; }
    .filter-row .form-select:focus { border-color:var(--c); box-shadow:0 0 0 .2rem rgba(79,70,229,.12); }

    .section-label { font-size:.68rem; font-weight:700; text-transform:uppercase;
                     letter-spacing:.08em; color:var(--c); }

    /* Tabs */
    .ortho-tabs .nav-link { color:#475569; background:#f8fafc; border:1px solid #e2e8f0;
                            font-weight:600; font-size:.85rem; padding:.4rem 1rem; }
    .ortho-tabs .nav-link.active { background:var(--c); border-color:var(--c); color:#fff; }
    .ortho-tabs .tab-count { background:rgba(0,0,0,.08); color:inherit; font-size:.7rem; margin-left:.35rem; }
    .ortho-tabs .nav-link.active .tab-count { background:rgba(255,255,255,.25); }

    /* Register table */
    .ortho-table thead th { font-size:.7rem; text-transform:uppercase; letter-spacing:.05em;
                            color:#64748b; font-weight:700; background:#f8fafc; }
    .case-row { cursor:pointer; }
    .case-row:hover { background:var(--c-light) !important; }
    .case-row.row-done { background:#f0fdf4; }
    .case-row.row-done:hover { background:#dcfce7 !important; }

    .badge-done    { background:#16a34a; }
    .badge-pending { background:#f59e0b; }

    .side-badge { display:inline-flex; align-items:center; justify-content:center;
                  width:1.4rem; height:1.4rem; border-radius:.35rem; font-size:.7rem;
                  font-weight:700; color:#fff; }
    .side-left  { background:#0ea5e9; }
    .side-right { background:#8b5cf6; }

    /* Case record */
    .status-strip { border-radius:.875rem; padding:1rem 1.25rem; margin-bottom:1.25rem;
                    display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
    .status-pending { background:#fffbeb; border:1px solid #fde68a; }
    .status-done    { background:#f0fdf4; border:1px solid #bbf7d0; }

    .flag { display:inline-block; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:.4rem;
            padding:.15rem .5rem; font-size:.78rem; margin:0 .25rem .25rem 0; }
    .flag-warn { background:#fef3c7; border-color:#fde68a; }

    .ref-item { display:flex; align-items:center; gap:.6rem; padding:.6rem .75rem;
                border:1px solid #e2e8f0; border-radius:.6rem; margin-bottom:.5rem; }
    .ref-item.is-done { background:#f0fdf4; border-color:#bbf7d0; }
    .ref-mark { width:1.5rem; height:1.5rem; border-radius:50%; flex-shrink:0;
                display:inline-flex; align-items:center; justify-content:center;
                background:#e2e8f0; color:#64748b; font-size:.75rem; }
    .ref-item.is-done .ref-mark { background:#16a34a; color:#fff; }

    /* Patient picker (new-case modal) */
    .patient-result { cursor:pointer; padding:.55rem .75rem; border-radius:.5rem; }
    .patient-result:hover { background:var(--c-light); }
    .patient-result.disabled { opacity:.55; cursor:not-allowed; }

    /* The <form> sits between .modal-content and .modal-body, which breaks Bootstrap's
       scrollable-modal flex chain — the body never gets a height and its overflow is
       clipped. Make the form the flex column that fills the content instead. */
    .modal-dialog-scrollable .modal-content > form {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        overflow: hidden;
    }
    .modal-dialog-scrollable .modal-content > form > .modal-body {
        overflow-y: auto;
        min-height: 0;
    }
</style>
