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

    /* Register "Remarks" — red pre-op red flags (allergy, anticoagulant, pending
       investigations, stale 2D echo). Kept compact so a row can hold several. */
    .remark-flag { display:inline-flex; align-items:center; gap:.2rem;
                   background:#fef2f2; border:1px solid #fecaca; color:#dc2626;
                   border-radius:.35rem; padding:.05rem .4rem; font-size:.68rem;
                   font-weight:600; line-height:1.5; white-space:nowrap; }
    .remark-flag i { font-size:.6rem; }
    .cc-remarks { display:flex; flex-wrap:wrap; gap:.25rem; margin-top:.4rem; }

    /* Case record */
    .status-strip { border-radius:.875rem; padding:1rem 1.25rem; margin-bottom:1.25rem;
                    display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
    .status-pending { background:#fffbeb; border:1px solid #fde68a; }
    .status-done    { background:#f0fdf4; border:1px solid #bbf7d0; }

    /* Postponement notice — dated reasons a case has been put off. */
    .postpone-notice { background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #f59e0b;
                       border-radius:.875rem; padding:.75rem 1rem; margin:-.25rem 0 1.25rem; }
    .postpone-notice .pn-head { display:flex; align-items:center; gap:.5rem; font-weight:700;
                                color:#b45309; font-size:.85rem; margin-bottom:.4rem; }
    .postpone-notice .pn-count { background:#f59e0b; color:#fff; border-radius:99px;
                                 padding:0 .45rem; font-size:.68rem; font-weight:700; }
    .postpone-notice .pn-list { list-style:none; margin:0; padding:0; }
    .postpone-notice .pn-item { display:flex; align-items:baseline; gap:.5rem; flex-wrap:wrap;
                                font-size:.82rem; padding:.25rem 0; border-top:1px dashed #fde68a; }
    .postpone-notice .pn-item:first-child { border-top:0; }
    .postpone-notice .pn-date { font-weight:700; color:#92400e; min-width:6.5rem; }
    .postpone-notice .pn-reason { color:#78350f; }
    .postpone-notice .pn-by { color:#a1793f; font-size:.75rem; }
    .postpone-notice .pn-remove { background:transparent; border:0; color:#b45309; opacity:.55; line-height:1;
                                  padding:.1rem .3rem; border-radius:.35rem; font-size:.72rem;
                                  cursor:pointer; transition:opacity .15s, background .15s, color .15s; }
    .postpone-notice .pn-remove:hover { opacity:1; background:#fee2e2; color:#dc2626; }

    .flag { display:inline-block; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:.4rem;
            padding:.15rem .5rem; font-size:.78rem; margin:0 .25rem .25rem 0; }
    .flag-warn { background:#fef3c7; border-color:#fde68a; }

    .ref-item { display:flex; align-items:center; flex-wrap:wrap; gap:.6rem; padding:.6rem .75rem;
                border:1px solid #e2e8f0; border-radius:.6rem; margin-bottom:.5rem; }
    .ref-item.is-done { background:#f0fdf4; border-color:#bbf7d0; }
    .ref-mark { width:1.5rem; height:1.5rem; border-radius:50%; flex-shrink:0;
                display:inline-flex; align-items:center; justify-content:center;
                background:#e2e8f0; color:#64748b; font-size:.75rem; }
    .ref-item.is-done .ref-mark { background:#16a34a; color:#fff; }
    /* Time elapsed since the referral date — fixed width so the rows stay aligned;
       the full "1 year 2 months and 4 days" wraps within it rather than widening the row. */
    .ref-age { flex-shrink:0; width:8rem; text-align:right; font-size:.72rem;
               font-weight:600; color:#94a3b8; line-height:1.25; }
    .ref-item.is-done .ref-age { color:#16a34a; }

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

    /* ── Register cards (shown instead of the table on phones) ───────────────── */
    .case-cards { padding: 0 1rem 1rem; display: flex; flex-direction: column; gap: .625rem; }
    .case-card {
        display: block; text-decoration: none; color: inherit;
        background: #fff; border: 1px solid #eef2f7; border-left: 4px solid var(--c-mid);
        border-radius: .75rem; padding: .75rem .875rem;
        box-shadow: 0 1px 3px rgba(0,0,0,.05); transition: transform .08s, box-shadow .12s;
    }
    .case-card:active { transform: scale(.985); }
    .case-card.is-done { border-left-color: #16a34a; background: #f6fef9; }
    .case-card .cc-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
    .case-card .cc-regno { font-size: .8rem; font-weight: 700; color: var(--c-dark); }
    .case-card .cc-name { font-weight: 600; color: #1e293b; margin-top: .25rem; font-size: .95rem; }
    .case-card .cc-meta { display: flex; align-items: center; gap: .4rem; flex-wrap: wrap;
                          margin-top: .3rem; font-size: .78rem; color: #64748b; }

    /* Floating install chip (bottom-centre on phones) */
    .ortho-install {
        position: fixed; left: 50%; transform: translateX(-50%);
        bottom: calc(1rem + env(safe-area-inset-bottom, 0)); z-index: 1041;
        border: 0; border-radius: 2rem; padding: .55rem 1.1rem;
        background: var(--c-dark); color: #fff; font-size: .82rem; font-weight: 600;
        box-shadow: 0 8px 22px rgba(67,56,202,.4);
    }

    /* Filter toggle button appended to the search bar (phones only) */
    .filter-toggle-btn { border-color: #e2e8f0; color: var(--c); background: #fff; }
    .filter-toggle-btn.active { background: var(--c); border-color: var(--c); color: #fff; }

    /* ── Phone layout tweaks ─────────────────────────────────────────────────── */
    @media (max-width: 767.98px) {
        /* Simplified role banner: just the icon + view name, no status/date column */
        .role-banner { padding: .875rem 1rem; border-radius: .875rem; margin-bottom: 1rem; }
        .role-banner h5 { font-size: 1.05rem; }
        .role-banner .text-end { display: none !important; }   /* "Surgery Register" + date */
        .role-banner .banner-inst { display: none !important; } /* institution / location line */

        /* Cards edge-to-edge feel */
        .ortho-card { border-radius: .875rem !important; overflow: visible; }
        .ortho-card-header { padding: .875rem 1rem !important; }
        .ortho-card .card-body { padding: 1rem; }

        /* The search + filter header sticks just under the 48px navbar so it
           stays reachable while the case list scrolls beneath it. */
        .ortho-card > .ortho-card-header {
            position: sticky; top: 48px; z-index: 20;
        }

        /* Filters collapse behind the toggle and slide down when opened */
        .filters-wrap { max-height: 0; overflow: hidden; transition: max-height .28s ease; }
        .filters-wrap.open { max-height: 240px; }
        .filters-wrap .filter-row { padding-top: .5rem; }

        /* Type tabs scroll horizontally rather than wrapping */
        .ortho-tabs { flex-wrap: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch;
                      padding-bottom: .25rem; }
        .ortho-tabs::-webkit-scrollbar { display: none; }
        .ortho-tabs .nav-link { white-space: nowrap; }

        /* Referral rows: let the date + elapsed wrap instead of overflowing */
        .ref-item { gap: .4rem; }
        .ref-item .referral-date { flex: 1 1 8rem; }
        .ref-age { width: auto; text-align: left; }

        /* Status strip stacks */
        .status-strip { flex-direction: column; align-items: stretch; }
        .status-strip form { flex-wrap: wrap; }
    }

    /* The filter toggle button is a phone-only affordance */
    @media (min-width: 768px) { .filter-toggle-btn { display: none; } }
</style>
