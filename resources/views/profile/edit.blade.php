@extends('layouts.clinical')

@section('title', 'My Account')

@push('styles')
<style>
/* ══════════════════════════════════════════════════════════════════
   ACCOUNT — one console card: a tabbed sidebar on the left, the active
   section on the right. Overview reads the record back; the other tabs
   edit it. Built to feel like a settings panel, not a form dump.
═══════════════════════════════════════════════════════════════════ */
.acct-shell {
    max-width: 1080px; margin: 0 auto;
    display: grid; grid-template-columns: 244px minmax(0, 1fr);
    background: #fff; border: 1px solid #e6e9ef; border-radius: 20px;
    box-shadow: 0 8px 30px rgba(16, 32, 64, .07);
    overflow: hidden;
}

/* ── Left: identity chip + vertical tabs ── */
.acct-side {
    background: #f8fafc; border-right: 1px solid #eef0f4;
    padding: 1.1rem .85rem; display: flex; flex-direction: column;
}
.side-id { text-align: center; padding: .5rem .3rem 1rem; }
.side-id .av {
    width: 60px; height: 60px; border-radius: 50%; margin: 0 auto .6rem;
    overflow: hidden; background: linear-gradient(160deg, #1c3a68, #2b5aa0);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 1.5rem; font-weight: 700;
    border: 2px solid #fff; box-shadow: 0 2px 10px rgba(20, 41, 77, .22);
}
.side-id .av img { width: 100%; height: 100%; object-fit: cover; }
.side-id .nm { font-weight: 700; font-size: .92rem; color: #0f172a; line-height: 1.25; }
.side-id .rl {
    font-size: .64rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
    color: #64748b; margin-top: .28rem;
    display: inline-flex; align-items: center; gap: .3rem;
}

.tabs-toggle { display: none; }  /* desktop shows the full list; toggle is mobile-only */
.side-tabs {
    display: flex; flex-direction: column; gap: .12rem;
    padding-top: .85rem; border-top: 1px solid #eef0f4;
}
.tab-link {
    display: flex; align-items: center; gap: .65rem; width: 100%;
    text-align: left; border: none; background: transparent;
    color: #475569; font-size: .875rem; font-weight: 500;
    padding: .62rem .7rem; border-radius: 11px; cursor: pointer;
    transition: background .15s, color .15s; white-space: nowrap;
}
.tab-link i { font-size: 1.05rem; width: 1.2rem; text-align: center; }
.tab-link .tl-chev { margin-left: auto; opacity: 0; font-size: .78rem; transition: opacity .15s; }
.tab-link:hover { background: #eef2f7; color: #14294d; }
.tab-link.active { background: #14294d; color: #fff; font-weight: 600; box-shadow: 0 3px 10px rgba(20,41,77,.25); }
.tab-link.active .tl-chev { opacity: .85; }
.tab-link:focus-visible { outline: 2px solid #2563eb; outline-offset: 1px; }

.side-foot { margin-top: auto; padding-top: 1rem; }
.side-foot a {
    display: flex; align-items: center; gap: .5rem;
    font-size: .8rem; color: #64748b; text-decoration: none;
    padding: .5rem .7rem; border-radius: 10px; transition: background .15s, color .15s;
}
.side-foot a:hover { background: #eef2f7; color: #14294d; }

/* ── Right: content area ── */
.acct-content { padding: 1.7rem 1.8rem; min-width: 0; }

.panel { display: none; }
.panel.active { display: block; animation: panelIn .24s ease; }
@keyframes panelIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

/* Section header shared by the editable tabs */
.sec-head { display: flex; gap: .85rem; align-items: flex-start; margin-bottom: 1.4rem; }
.sec-ic {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
}
.sec-head h2 { font-size: 1.08rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -.01em; }
.sec-head p { font-size: .82rem; color: #64748b; margin: .15rem 0 0; }

/* ── Overview ── */
.ov-card { border: 1px solid #e9edf3; border-radius: 16px; overflow: hidden; }
.ov-banner {
    height: 104px;
    background: linear-gradient(120deg, #14294d 0%, #21447c 58%, #2b5aa0 100%);
    position: relative;
}
.ov-banner::after {
    content: ""; position: absolute; inset: 0;
    background: radial-gradient(120% 130% at 85% -20%, rgba(255,255,255,.16), transparent 55%);
}
.ov-main { padding: 0 1.4rem 1.4rem; }

.ov-top {
    display: flex; align-items: flex-end; gap: 1.1rem;
    margin-top: -46px; flex-wrap: wrap;
}
.av-ring {
    width: 96px; height: 96px; border-radius: 50%; padding: 4px; flex-shrink: 0;
    background: conic-gradient(var(--ring-c) calc(var(--pct) * 1%), #e2e8f0 0);
    position: relative;
}
.avatar-circle {
    width: 100%; height: 100%; border-radius: 50%;
    border: 3px solid #fff; overflow: hidden; background: #1c3a68;
    display: flex; align-items: center; justify-content: center;
    font-size: 2.1rem; font-weight: 700; color: #fff;
}
.avatar-circle img { width: 100%; height: 100%; object-fit: cover; }
.avatar-cam-btn {
    position: absolute; bottom: 3px; right: 3px;
    width: 30px; height: 30px; border-radius: 50%;
    background: #fff; color: #1c3561; border: 2px solid #23457e;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: .76rem;
    box-shadow: 0 2px 7px rgba(0,0,0,.25); transition: background .15s, transform .15s;
}
.avatar-cam-btn:hover { background: #eef2f7; transform: translateY(-1px); }
.avatar-cam-btn:focus-visible { outline: 2px solid #23457e; outline-offset: 2px; }

.ov-idblock { flex: 1 1 auto; padding-bottom: .2rem; min-width: 0; }
.ov-name { font-size: 1.28rem; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -.02em; }
.ov-spec { font-size: .86rem; color: #64748b; margin-top: .1rem; }
.ov-role {
    display: inline-flex; align-items: center; gap: .35rem; margin-top: .5rem;
    background: #eaf1fb; color: #1d4ed8; border: 1px solid #d7e5fb;
    border-radius: 99px; padding: .22rem .7rem;
    font-size: .64rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
}
.ov-pct {
    margin-left: auto; text-align: right; padding-bottom: .3rem; flex-shrink: 0;
}
.ov-pct .n { font-size: 1.15rem; font-weight: 800; color: #0f172a; line-height: 1; }
.ov-pct .l { font-size: .68rem; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; }

.ov-grid {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .1rem 2rem; margin-top: 1.5rem;
}
.ov-item { padding: .7rem 0; border-top: 1px solid #f1f4f8; display: flex; flex-direction: column; gap: .15rem; }
.ov-item .k {
    font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8;
    display: inline-flex; align-items: center; gap: .38rem;
}
.ov-item .v { font-size: .9rem; color: #1e293b; font-weight: 500; word-break: break-word; }
.ov-item .v.muted { color: #94a3b8; font-weight: 400; font-style: italic; }
.ov-item .v.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; letter-spacing: .02em; }
.ov-item.wide { grid-column: 1 / -1; }

/* ── Form ── */
.form-label { font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: .3rem; }
.form-control, .form-select { font-size: .875rem; }
.strength-track { height: 4px; background: #e9ecef; border-radius: 2px; }
.strength-fill  { height: 4px; border-radius: 2px; transition: width .3s, background .3s; }

.pc-actions {
    display: flex; justify-content: flex-end; align-items: center; gap: .75rem;
    margin-top: 1.5rem; padding-top: 1.15rem; border-top: 1px solid #eef0f4;
}
.pc-actions.between { justify-content: space-between; }
.pc-hint { color: #64748b; font-size: .8rem; }

/* ══ Tablet / mobile: stack the sidebar on top, tabs become a segmented strip.
   The page still sits under the system's main navbar (layouts.clinical). ══ */
@media (max-width: 767.98px) {
    .acct-shell { grid-template-columns: 1fr; border-radius: 16px; }
    .acct-side { border-right: none; border-bottom: 1px solid #eef0f4; padding: .9rem .8rem; }

    .side-id { display: flex; align-items: center; gap: .7rem; text-align: left; padding: .1rem .2rem .85rem; }
    .side-id .av { margin: 0; width: 44px; height: 44px; font-size: 1.1rem; }
    .side-id .nm { font-size: .92rem; }

    /* Collapsed menu: the toggle shows the current section; tapping it drops
       down the rest, and picking one closes the menu again. */
    .tabs-toggle {
        display: flex; align-items: center; justify-content: space-between; gap: .5rem;
        width: 100%; margin-top: .85rem; padding: .62rem .9rem;
        background: #14294d; color: #fff; border: none; border-radius: 12px;
        font-size: .9rem; font-weight: 600; cursor: pointer;
        box-shadow: 0 3px 10px rgba(20, 41, 77, .22);
    }
    .tabs-toggle .tt-cur { display: inline-flex; align-items: center; gap: .55rem; min-width: 0; }
    .tabs-toggle .tt-cur i { font-size: 1.05rem; }
    .tabs-toggle .tt-cur span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tabs-toggle .tt-chev { transition: transform .2s; font-size: .8rem; flex-shrink: 0; }
    .tabs-toggle.open .tt-chev { transform: rotate(180deg); }

    .side-tabs { display: none; padding-top: 0; border-top: none; }
    .side-tabs.open {
        display: flex; flex-direction: column; gap: .1rem;
        margin-top: .4rem; padding: .4rem;
        background: #fff; border: 1px solid #e6e9ef; border-radius: 12px;
        box-shadow: 0 8px 20px rgba(16, 32, 64, .1);
    }
    .tab-link .tl-chev { display: none; }

    .side-foot { display: none; }
    .acct-content { padding: 1.25rem 1.1rem; }

    /* Centered profile header reads better on a narrow screen. */
    .ov-top { flex-direction: column; align-items: center; text-align: center; margin-top: -46px; }
    .ov-idblock { text-align: center; }
    .ov-pct { margin: .35rem auto 0; text-align: center; }
    .ov-grid { grid-template-columns: 1fr; gap: 0; }

    /* 16px inputs stop iOS from zooming the page when a field is focused. */
    .form-control, .form-select { font-size: 16px; padding: .55rem .75rem; }
}

@media (max-width: 575.98px) {
    .acct-content { padding: 1.15rem .95rem; }
    .ov-main { padding: 0 1rem 1.1rem; }
    .ov-top { margin-top: -40px; }
    .ov-name { font-size: 1.15rem; }
    .sec-head { margin-bottom: 1.1rem; }
    .pc-actions { flex-direction: column-reverse; align-items: stretch; }
    .pc-actions.between { align-items: stretch; }
    .pc-actions .btn { width: 100%; }
    .pc-hint { text-align: center; }
}

@media (prefers-reduced-motion: reduce) {
    .panel.active { animation: none; }
    .avatar-cam-btn { transition: none; }
}
</style>
@endpush

@section('content')
@php
    // Profile completeness — a real signal that nudges staff to finish their
    // record. Ten optional fields; percentage of those that are filled.
    $optional = [
        $user->designation, $user->specialty, $user->qualification, $user->registration_no,
        $user->phone, $user->address, $user->dob, $user->gender, $user->bio,
        $user->profileImageUrl(),
    ];
    $filled = collect($optional)->filter(fn ($v) => filled($v))->count();
    $pct    = (int) round($filled / count($optional) * 100);
    $meterColor = $pct >= 80 ? '#22c55e' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
    $backUrl = Auth::user()->isAdmin() ? route('admin.dashboard') : route('clinical.dashboard');
@endphp

@if(session('success'))
    <div class="alert alert-success py-2 mb-3 d-flex align-items-center" style="max-width:1080px; margin-inline:auto; font-size:.85rem;">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

<div class="acct-shell">

    {{-- ─────────────────────────── LEFT: TABS ─────────────────────────── --}}
    <aside class="acct-side">
        <div class="side-id">
            <div class="av">
                @if($user->profileImageUrl())
                    <img src="{{ $user->profileImageUrl() }}" alt="Profile photo">
                @else
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                @endif
            </div>
            <div>
                <div class="nm">{{ $user->name }}</div>
                <div class="rl">
                    <i class="bi {{ $user->isAdmin() ? 'bi-shield-lock-fill' : 'bi-heart-pulse-fill' }}"></i>
                    {{ $user->isAdmin() ? 'Administrator' : 'Clinical Staff' }}
                </div>
            </div>
        </div>

        {{-- Mobile only: collapses the tab list behind the current section. --}}
        <button type="button" class="tabs-toggle" id="tabsToggle" aria-expanded="false" aria-controls="sideTabs" aria-label="Show account sections">
            <span class="tt-cur"><i class="bi bi-person-vcard"></i><span>Overview</span></span>
            <i class="bi bi-chevron-down tt-chev"></i>
        </button>

        <nav class="side-tabs" id="sideTabs" role="tablist" aria-label="Account sections">
            <button type="button" class="tab-link active" data-sec="overview" role="tab" aria-selected="true">
                <i class="bi bi-person-vcard"></i><span>Overview</span><i class="bi bi-chevron-right tl-chev"></i>
            </button>
            <button type="button" class="tab-link" data-sec="personal" role="tab" aria-selected="false">
                <i class="bi bi-person-fill"></i><span>Personal</span><i class="bi bi-chevron-right tl-chev"></i>
            </button>
            <button type="button" class="tab-link" data-sec="professional" role="tab" aria-selected="false">
                <i class="bi bi-briefcase-fill"></i><span>Professional</span><i class="bi bi-chevron-right tl-chev"></i>
            </button>
            <button type="button" class="tab-link" data-sec="contact" role="tab" aria-selected="false">
                <i class="bi bi-telephone-fill"></i><span>Contact</span><i class="bi bi-chevron-right tl-chev"></i>
            </button>
            <button type="button" class="tab-link" data-sec="security" role="tab" aria-selected="false">
                <i class="bi bi-shield-lock-fill"></i><span>Security</span><i class="bi bi-chevron-right tl-chev"></i>
            </button>
        </nav>

        <div class="side-foot">
            <a href="{{ $backUrl }}"><i class="bi bi-arrow-left"></i>Back to dashboard</a>
        </div>
    </aside>

    {{-- ─────────────────────────── RIGHT: CONTENT ─────────────────────────── --}}
    <div class="acct-content">

        {{-- ══ OVERVIEW ══ --}}
        <section class="panel active" id="panel-overview">
            <div class="ov-card">
                <div class="ov-banner"></div>
                <div class="ov-main">
                    <div class="ov-top">
                        <div class="av-ring" style="--pct: {{ $pct }}; --ring-c: {{ $meterColor }};">
                            <div class="avatar-circle" id="avatarCircle">
                                @if($user->profileImageUrl())
                                    <img src="{{ $user->profileImageUrl() }}" id="avatarImg" alt="Profile photo">
                                @else
                                    <span id="avatarInitial">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                @endif
                            </div>
                            <button type="button" class="avatar-cam-btn" id="avatarCamBtn" title="Upload photo" aria-label="Upload profile photo">
                                <i class="bi bi-camera-fill"></i>
                            </button>
                        </div>

                        <div class="ov-idblock">
                            <h2 class="ov-name">{{ $user->designation ? $user->designation . ' ' : '' }}{{ $user->name }}</h2>
                            <div class="ov-spec">{{ $user->specialty ?: 'Specialty not set' }}</div>
                            <span class="ov-role">
                                <i class="bi bi-patch-check-fill"></i>{{ $user->isAdmin() ? 'Administrator' : 'Clinical Staff' }}
                            </span>
                        </div>

                        <div class="ov-pct">
                            <div class="n" style="color: {{ $meterColor }};">{{ $pct }}%</div>
                            <div class="l">Complete</div>
                        </div>
                    </div>

                    <div class="ov-grid">
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-building"></i>Institution</span>
                            <span class="v {{ $user->institution ? '' : 'muted' }}">{{ $user->institution?->name ?? 'Not set' }}</span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-card-text"></i>Registration no.</span>
                            <span class="v mono {{ $user->registration_no ? '' : 'muted' }}">{{ $user->registration_no ?: 'Not set' }}</span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-mortarboard-fill"></i>Qualifications</span>
                            <span class="v {{ $user->qualification ? '' : 'muted' }}">{{ $user->qualification ?: 'Not set' }}</span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-gender-ambiguous"></i>Gender</span>
                            <span class="v {{ $user->gender ? '' : 'muted' }}">{{ $user->gender ? ucfirst($user->gender) : 'Not set' }}</span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-envelope-fill"></i>Email</span>
                            <span class="v">{{ $user->email }}</span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-telephone-fill"></i>Phone</span>
                            <span class="v {{ $user->phone ? '' : 'muted' }}">{{ $user->phone ?: 'Not set' }}</span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-calendar-event"></i>Date of birth</span>
                            <span class="v {{ $user->dob ? '' : 'muted' }}">
                                {{ $user->dob ? $user->dob->format('d M Y') . ' · ' . $user->dob->age . ' yrs' : 'Not set' }}
                            </span>
                        </div>
                        <div class="ov-item">
                            <span class="k"><i class="bi bi-geo-alt-fill"></i>Address</span>
                            <span class="v {{ $user->address ? '' : 'muted' }}">{{ $user->address ?: 'Not set' }}</span>
                        </div>
                        <div class="ov-item wide">
                            <span class="k"><i class="bi bi-chat-left-quote-fill"></i>Bio</span>
                            <span class="v {{ $user->bio ? '' : 'muted' }}">{{ $user->bio ?: 'No bio added yet.' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══ PERSONAL (holds the file upload → enctype) ══ --}}
        <section class="panel" id="panel-personal">
            <div class="sec-head">
                <div class="sec-ic" style="background:#e3f0ff; color:#1d4ed8;"><i class="bi bi-person-fill"></i></div>
                <div>
                    <h2>Personal information</h2>
                    <p>Your name, photo, and how the system addresses you.</p>
                </div>
            </div>

            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="file" id="profileImageInput" name="profile_image"
                       accept="image/jpeg,image/png,image/webp" class="d-none">

                @if($errors->hasAny(['name','email','dob','gender','bio','profile_image']))
                    <div class="alert alert-danger py-2 mb-3" style="font-size:.85rem;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        @foreach($errors->only(['name','email','dob','gender','bio','profile_image']) as $msgs)
                            @foreach($msgs as $m)<div>{{ $m }}</div>@endforeach
                        @endforeach
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full name <span class="text-danger">*</span></label>
                        <input type="text" name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $user->name) }}" required maxlength="255">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email address <span class="text-danger">*</span></label>
                        <input type="email" name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $user->email) }}" required maxlength="255">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">Date of birth</label>
                        <input type="date" name="dob"
                               class="form-control @error('dob') is-invalid @enderror"
                               value="{{ old('dob', $user->dob?->format('Y-m-d')) }}">
                        @error('dob')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                            <option value="">— Select —</option>
                            <option value="male"   {{ old('gender', $user->gender) === 'male'   ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ old('gender', $user->gender) === 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other"  {{ old('gender', $user->gender) === 'other'  ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Age</label>
                        <input type="text" class="form-control bg-light"
                               value="{{ $user->dob ? $user->dob->age . ' years old' : '—' }}" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Bio / about me</label>
                        <textarea name="bio" rows="4"
                                  class="form-control @error('bio') is-invalid @enderror"
                                  placeholder="Write a short bio about yourself…"
                                  maxlength="1000" id="bioTextarea">{{ old('bio', $user->bio) }}</textarea>
                        <div class="d-flex justify-content-end mt-1">
                            <small class="text-muted" id="bioCount">{{ strlen(old('bio', $user->bio ?? '')) }}/1000</small>
                        </div>
                        @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="pc-actions between">
                    <span class="pc-hint">
                        <i class="bi bi-image me-1"></i>Use the camera icon on your Overview photo to change your picture.
                    </span>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i>Save changes
                    </button>
                </div>
            </form>
        </section>

        {{-- ══ PROFESSIONAL ══ --}}
        <section class="panel" id="panel-professional">
            <div class="sec-head">
                <div class="sec-ic" style="background:#eae7ff; color:#5b21b6;"><i class="bi bi-briefcase-fill"></i></div>
                <div>
                    <h2>Professional details</h2>
                    <p>Credentials that appear on the documents you sign.</p>
                </div>
            </div>

            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                <input type="hidden" name="name"  value="{{ $user->name }}">
                <input type="hidden" name="email" value="{{ $user->email }}">

                @if($errors->hasAny(['designation','specialty','qualification','registration_no']))
                    <div class="alert alert-danger py-2 mb-3" style="font-size:.85rem;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the errors below.
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <label class="form-label">Title</label>
                        <select name="designation" class="form-select @error('designation') is-invalid @enderror">
                            <option value="">— None —</option>
                            @foreach(['Dr.','Prof.','Mr.','Mrs.','Ms.','Rev.'] as $d)
                                <option value="{{ $d }}" {{ old('designation', $user->designation) === $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Specialty / role</label>
                        <input type="text" name="specialty"
                               class="form-control @error('specialty') is-invalid @enderror"
                               placeholder="e.g. General Medicine, Cardiology, Staff Nurse…"
                               value="{{ old('specialty', $user->specialty) }}" maxlength="100">
                        @error('specialty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Qualifications</label>
                        <input type="text" name="qualification"
                               class="form-control @error('qualification') is-invalid @enderror"
                               placeholder="e.g. MBBS, MD (Medicine), MRCP (UK)"
                               value="{{ old('qualification', $user->qualification) }}" maxlength="200">
                        @error('qualification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Registration no.</label>
                        <input type="text" name="registration_no"
                               class="form-control @error('registration_no') is-invalid @enderror"
                               placeholder="SLMC / professional reg."
                               value="{{ old('registration_no', $user->registration_no) }}" maxlength="50">
                        @error('registration_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="pc-actions">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i>Save changes
                    </button>
                </div>
            </form>
        </section>

        {{-- ══ CONTACT ══ --}}
        <section class="panel" id="panel-contact">
            <div class="sec-head">
                <div class="sec-ic" style="background:#d7f5f0; color:#0f766e;"><i class="bi bi-telephone-fill"></i></div>
                <div>
                    <h2>Contact information</h2>
                    <p>How colleagues and the hospital reach you.</p>
                </div>
            </div>

            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                <input type="hidden" name="name"  value="{{ $user->name }}">
                <input type="hidden" name="email" value="{{ $user->email }}">

                @if($errors->hasAny(['phone','address']))
                    <div class="alert alert-danger py-2 mb-3" style="font-size:.85rem;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the errors below.
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Phone / mobile</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone-fill text-muted"></i></span>
                            <input type="tel" name="phone"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   placeholder="+94 77 000 0000"
                                   value="{{ old('phone', $user->phone) }}" maxlength="20">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Residential address</label>
                        <textarea name="address" rows="3"
                                  class="form-control @error('address') is-invalid @enderror"
                                  placeholder="No., Street, City, Province…"
                                  maxlength="500">{{ old('address', $user->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="pc-actions">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i>Save changes
                    </button>
                </div>
            </form>
        </section>

        {{-- ══ SECURITY ══ --}}
        <section class="panel" id="panel-security">
            <div class="sec-head">
                <div class="sec-ic" style="background:#fef0d9; color:#b45309;"><i class="bi bi-shield-lock-fill"></i></div>
                <div>
                    <h2>Password &amp; security</h2>
                    <p>Change the password you use to sign in.</p>
                </div>
            </div>

            <form action="{{ route('profile.password') }}" method="POST">
                @csrf

                @if($errors->hasAny(['current_password','password']))
                    <div class="alert alert-danger py-2 mb-3" style="font-size:.85rem;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        @foreach($errors->only(['current_password','password']) as $msgs)
                            @foreach($msgs as $m)<div>{{ $m }}</div>@endforeach
                        @endforeach
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Current password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="current_password" id="currentPwd"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   autocomplete="current-password">
                            <button type="button" class="btn btn-outline-secondary toggle-pwd" data-target="currentPwd">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="w-100"></div>
                    <div class="col-md-6">
                        <label class="form-label">New password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password" id="newPwd"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password" minlength="8"
                                   oninput="checkStrength(this.value)">
                            <button type="button" class="btn btn-outline-secondary toggle-pwd" data-target="newPwd">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="strength-track mt-2">
                            <div class="strength-fill" id="strengthFill" style="width:0;"></div>
                        </div>
                        <small id="strengthLabel" class="text-muted" style="font-size:.75rem; min-height:1.2em; display:block;"></small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm new password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password_confirmation" id="confirmPwd"
                                   class="form-control" autocomplete="new-password" minlength="8"
                                   oninput="checkMatch()">
                            <button type="button" class="btn btn-outline-secondary toggle-pwd" data-target="confirmPwd">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </div>
                        <small id="matchLabel" style="font-size:.75rem; min-height:1.2em; display:block;"></small>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded" style="background:#fff8f0; border:1px solid #fed7aa; font-size:.8125rem;">
                            <i class="bi bi-info-circle-fill text-warning me-1"></i>
                            Minimum <strong>8 characters</strong>. Mix uppercase, lowercase, numbers and symbols for a stronger password.
                        </div>
                    </div>
                </div>

                <div class="pc-actions">
                    <button type="submit" class="btn btn-warning px-4 fw-semibold">
                        <i class="bi bi-shield-lock-fill me-1"></i>Update password
                    </button>
                </div>
            </form>
        </section>

    </div>{{-- .acct-content --}}
</div>{{-- .acct-shell --}}
@endsection

@push('scripts')
<script>
// ── Collapsible tab menu (mobile) ──
const tabsToggle = document.getElementById('tabsToggle');
const sideTabs   = document.getElementById('sideTabs');

function closeTabsMenu() {
    sideTabs.classList.remove('open');
    tabsToggle.classList.remove('open');
    tabsToggle.setAttribute('aria-expanded', 'false');
}
// Mirror the active tab's icon + label onto the toggle button.
function syncToggle(link) {
    const iconClass = link.querySelector('i').className;
    const label     = link.querySelector('span').textContent;
    tabsToggle.querySelector('.tt-cur').innerHTML =
        '<i class="' + iconClass + '"></i><span>' + label + '</span>';
}

tabsToggle.addEventListener('click', function () {
    const open = sideTabs.classList.toggle('open');
    this.classList.toggle('open', open);
    this.setAttribute('aria-expanded', open ? 'true' : 'false');
});
// Tap outside the menu closes it.
document.addEventListener('click', function (e) {
    if (sideTabs.classList.contains('open') && !e.target.closest('.acct-side')) closeTabsMenu();
});

// ── Tab switching ──
document.querySelectorAll('.tab-link').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.tab-link').forEach(b => {
            b.classList.remove('active');
            b.setAttribute('aria-selected', 'false');
        });
        document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        this.setAttribute('aria-selected', 'true');
        document.getElementById('panel-' + this.dataset.sec).classList.add('active');
        syncToggle(this);
        closeTabsMenu();
    });
});

function showSection(sec) {
    const link = document.querySelector('.tab-link[data-sec="' + sec + '"]');
    if (link) link.click();
}

// ── Jump straight to Security from a URL fragment ──
(function () {
    if (['#security', '#tab-password'].includes(window.location.hash)) showSection('security');
})();

// ── Camera button → open the file picker ──
document.getElementById('avatarCamBtn').addEventListener('click', function () {
    document.getElementById('profileImageInput').click();
});

// ── Preview the chosen photo (overview + navbar avatar), then jump to Personal to save ──
document.getElementById('profileImageInput').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        document.getElementById('avatarCircle').innerHTML =
            '<img src="' + e.target.result + '" alt="Preview">';
        const nbAvatar = document.querySelector('.nb-avatar');
        if (nbAvatar) {
            nbAvatar.style.background = 'transparent';
            nbAvatar.style.border = 'none';
            nbAvatar.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">';
        }
        showSection('personal');
    };
    reader.readAsDataURL(file);
});

// ── Bio counter ──
const bioEl = document.getElementById('bioTextarea');
const bioCountEl = document.getElementById('bioCount');
if (bioEl && bioCountEl) {
    bioEl.addEventListener('input', function () {
        bioCountEl.textContent = this.value.length + '/1000';
    });
}

// ── Show / hide password ──
document.querySelectorAll('.toggle-pwd').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const inp = document.getElementById(this.dataset.target);
        const icon = this.querySelector('i');
        if (inp.type === 'password') { inp.type = 'text';  icon.className = 'bi bi-eye-slash-fill'; }
        else                         { inp.type = 'password'; icon.className = 'bi bi-eye-fill'; }
    });
});

// ── Password strength ──
function checkStrength(val) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    if (!val) { fill.style.width = '0'; fill.style.background = ''; label.textContent = ''; return; }
    let s = 0;
    if (val.length >= 8)  s++;
    if (val.length >= 12) s++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) s++;
    if (/\d/.test(val)) s++;
    if (/[^A-Za-z0-9]/.test(val)) s++;
    const lvls = [
        { w:'20%', c:'#ef4444', t:'Very weak' },
        { w:'40%', c:'#f97316', t:'Weak' },
        { w:'60%', c:'#eab308', t:'Fair' },
        { w:'80%', c:'#22c55e', t:'Strong' },
        { w:'100%',c:'#16a34a', t:'Very strong' },
    ];
    const lvl = lvls[Math.min(s - 1, 4)] || lvls[0];
    fill.style.width = lvl.w;
    fill.style.background = lvl.c;
    label.style.color = lvl.c;
    label.textContent = lvl.t;
    checkMatch();
}

// ── Confirm-password match ──
function checkMatch() {
    const newVal  = document.getElementById('newPwd').value;
    const confVal = document.getElementById('confirmPwd').value;
    const label   = document.getElementById('matchLabel');
    if (!confVal) { label.textContent = ''; return; }
    if (newVal === confVal) { label.style.color = '#16a34a'; label.textContent = '✓ Passwords match'; }
    else                    { label.style.color = '#ef4444'; label.textContent = '✗ Passwords do not match'; }
}
</script>
@endpush
