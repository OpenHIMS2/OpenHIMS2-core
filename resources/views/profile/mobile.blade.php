<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>OpenHIMS2 &mdash; My Account</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#16294d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">

    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

@php
    $optional = [
        $user->designation, $user->specialty, $user->qualification, $user->registration_no,
        $user->phone, $user->address, $user->dob, $user->gender, $user->bio,
        $user->profileImageUrl(),
    ];
    $filled = collect($optional)->filter(fn ($v) => filled($v))->count();
    $pct    = (int) round($filled / count($optional) * 100);
    $meterColor = $pct >= 80 ? '#4ade80' : ($pct >= 50 ? '#fbbf24' : '#fb7185');
    $backUrl = Auth::user()->isAdmin() ? route('admin.dashboard') : route('clinical.dashboard');
    $initial = strtoupper(substr($user->name, 0, 1));
@endphp

<style>
:root {
    --navy-1:#16294d; --navy-2:#23457e; --navy-3:#2b5192;
    --ink:#0f172a; --muted:#64748b; --line:#e6e9ef; --bg:#eef1f6;
    --safe-top: env(safe-area-inset-top, 0px);
    --safe-bot: env(safe-area-inset-bottom, 0px);
    --bar: 54px;
}
* { -webkit-tap-highlight-color: transparent; }
html, body {
    margin:0; height:100%; background:var(--bg); color:var(--ink);
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
    overscroll-behavior-y:none;
}
body { overflow:hidden; }
a { text-decoration:none; }

/* ── Screen stack ── */
.screen {
    position:fixed; inset:0; display:flex; flex-direction:column;
    background:var(--bg);
    transform:translateX(100%); transition:transform .28s cubic-bezier(.4,0,.2,1);
    will-change:transform; z-index:2;
}
.screen.base { transform:none; z-index:1; }
.screen.open { transform:none; }

/* ── App bar ── */
.appbar {
    flex:0 0 auto; height:calc(var(--bar) + var(--safe-top)); padding-top:var(--safe-top);
    background:var(--navy-1); color:#fff;
    display:grid; grid-template-columns:56px 1fr 56px; align-items:center;
    box-shadow:0 2px 10px rgba(16,32,64,.18); position:relative; z-index:3;
}
.appbar .title { text-align:center; font-size:1.02rem; font-weight:700; letter-spacing:-.01em; }
.appbar button, .appbar a.iconbtn {
    background:none; border:none; color:#fff; height:100%;
    display:flex; align-items:center; justify-content:center; font-size:1.35rem;
}
.appbar .save {
    font-size:.92rem; font-weight:600; padding-right:16px; justify-content:flex-end;
}

/* ── Scroll body ── */
.scroll {
    flex:1 1 auto; overflow-y:auto; -webkit-overflow-scrolling:touch;
    padding-bottom:calc(24px + var(--safe-bot));
}

/* ── Hero ── */
.hero {
    background:linear-gradient(165deg,var(--navy-1) 0%,var(--navy-2) 60%,var(--navy-3) 100%);
    color:#fff; padding:1.4rem 1.2rem 1.6rem; text-align:center; position:relative; overflow:hidden;
}
.hero::before{ content:""; position:absolute; inset:0;
    background:radial-gradient(120% 100% at 85% -10%, rgba(255,255,255,.15), transparent 55%); }
.hero > * { position:relative; z-index:1; }
.hero-av { position:relative; width:92px; height:92px; margin:0 auto .8rem; }
.hero-av .circle {
    width:92px; height:92px; border-radius:50%; overflow:hidden;
    border:3px solid rgba(255,255,255,.5); background:rgba(255,255,255,.16);
    display:flex; align-items:center; justify-content:center; font-size:2.2rem; font-weight:700;
}
.hero-av .circle img { width:100%; height:100%; object-fit:cover; }
.hero-av .cam {
    position:absolute; bottom:-2px; right:-2px; width:30px; height:30px; border-radius:50%;
    background:#fff; color:var(--navy-1); border:2px solid var(--navy-2);
    display:flex; align-items:center; justify-content:center; font-size:.8rem;
    box-shadow:0 1px 6px rgba(0,0,0,.25);
}
.hero h1 { font-size:1.2rem; font-weight:700; margin:0; line-height:1.2; }
.hero .spec { font-size:.85rem; opacity:.85; margin-top:.15rem; }
.hero .role {
    display:inline-flex; align-items:center; gap:.35rem; margin-top:.7rem;
    background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.24);
    border-radius:99px; padding:.24rem .8rem; font-size:.62rem; font-weight:700;
    letter-spacing:.07em; text-transform:uppercase;
}
.hero .meter { margin-top:1.1rem; text-align:left; }
.hero .meter-top { display:flex; justify-content:space-between; font-size:.68rem;
    text-transform:uppercase; letter-spacing:.06em; opacity:.9; }
.hero .meter-track { height:6px; border-radius:99px; margin-top:.35rem;
    background:rgba(255,255,255,.2); overflow:hidden; }
.hero .meter-fill { height:100%; border-radius:99px; }

/* ── Grouped list (iOS-style) ── */
.group-label { font-size:.72rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase;
    color:var(--muted); padding:1.1rem 1.25rem .45rem; }
.list { background:#fff; border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
.row {
    display:flex; align-items:center; gap:.85rem; width:100%;
    padding:.9rem 1.1rem; border:none; background:#fff; color:var(--ink);
    font-size:.95rem; text-align:left; position:relative;
}
.row:active { background:#f1f5f9; }
.row + .row::before { content:""; position:absolute; left:56px; right:0; top:0; height:1px; background:var(--line); }
.row .ic { width:34px; height:34px; border-radius:9px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size:1.05rem; }
.row .lbl { flex:1 1 auto; }
.row .lbl small { display:block; color:var(--muted); font-size:.78rem; font-weight:400; margin-top:.05rem; }
.row .chev { color:#cbd5e1; font-size:1.1rem; }

/* ── Forms in sub-screens ── */
.form-wrap { padding:1rem 1.1rem; }
.form-label { font-size:.78rem; font-weight:600; color:#374151; margin-bottom:.3rem; }
.form-control, .form-select { font-size:1rem; padding:.6rem .8rem; border-radius:11px; }
.form-control:focus, .form-select:focus { box-shadow:0 0 0 .2rem rgba(35,69,126,.15); border-color:var(--navy-2); }
.field { margin-bottom:1rem; }
.hint { color:var(--muted); font-size:.78rem; margin-top:.3rem; }
.photo-row { display:flex; align-items:center; gap:1rem; margin-bottom:1.1rem; }
.photo-row .pv { width:64px; height:64px; border-radius:50%; overflow:hidden; flex-shrink:0;
    background:var(--navy-2); color:#fff; display:flex; align-items:center; justify-content:center;
    font-size:1.5rem; font-weight:700; border:2px solid var(--line); }
.photo-row .pv img { width:100%; height:100%; object-fit:cover; }

.strength-track { height:5px; background:#e9ecef; border-radius:3px; margin-top:.5rem; }
.strength-fill { height:5px; border-radius:3px; width:0; transition:width .3s, background .3s; }

.pwd-wrap { position:relative; }
.pwd-wrap .toggle { position:absolute; right:6px; top:50%; transform:translateY(-50%);
    background:none; border:none; color:var(--muted); width:40px; height:40px; font-size:1.05rem; }

/* ── Toast ── */
.toast-flash {
    position:fixed; left:12px; right:12px; top:calc(var(--safe-top) + 8px); z-index:50;
    border-radius:12px; padding:.8rem 1rem; font-size:.9rem; font-weight:500; color:#fff;
    box-shadow:0 8px 24px rgba(0,0,0,.2); display:flex; align-items:center; gap:.5rem;
    animation:drop .3s ease;
}
.toast-flash.ok { background:#16a34a; } .toast-flash.err { background:#dc2626; }
@keyframes drop { from { transform:translateY(-16px); opacity:0; } to { transform:none; opacity:1; } }

.alert-inline { border-radius:11px; font-size:.85rem; padding:.7rem .85rem; margin-bottom:1rem;
    background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }

@media (prefers-reduced-motion: reduce){ .screen { transition:none; } }
</style>
</head>
<body>

@if(session('success'))
    <div class="toast-flash ok" id="flash"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>
@elseif(session('error'))
    <div class="toast-flash err" id="flash"><i class="bi bi-exclamation-triangle-fill"></i>{{ session('error') }}</div>
@endif

{{-- ══════════════════════ HOME ══════════════════════ --}}
<div class="screen base" id="screen-home">
    <div class="appbar">
        <a href="{{ $backUrl }}" class="iconbtn" aria-label="Back"><i class="bi bi-chevron-left"></i></a>
        <div class="title">My Account</div>
        <span></span>
    </div>
    <div class="scroll">
        <div class="hero">
            <div class="hero-av">
                <div class="circle" id="heroAv">
                    @if($user->profileImageUrl())
                        <img src="{{ $user->profileImageUrl() }}" alt="Profile photo">
                    @else
                        <span>{{ $initial }}</span>
                    @endif
                </div>
                <button type="button" class="cam" id="heroCam" aria-label="Change photo"><i class="bi bi-camera-fill"></i></button>
            </div>
            <h1>{{ $user->designation ? $user->designation.' ' : '' }}{{ $user->name }}</h1>
            @if($user->specialty)<div class="spec">{{ $user->specialty }}</div>@endif
            <span class="role">
                <i class="bi {{ $user->isAdmin() ? 'bi-shield-lock-fill' : 'bi-heart-pulse-fill' }}"></i>
                {{ $user->isAdmin() ? 'Administrator' : 'Clinical Staff' }}
            </span>
            <div class="meter">
                <div class="meter-top"><span>Profile complete</span><span>{{ $pct }}%</span></div>
                <div class="meter-track"><div class="meter-fill" style="width:{{ $pct }}%;background:{{ $meterColor }};"></div></div>
            </div>
        </div>

        <div class="group-label">Account</div>
        <div class="list">
            <button class="row" data-open="personal">
                <span class="ic" style="background:#e3f0ff;color:#1d4ed8;"><i class="bi bi-person-fill"></i></span>
                <span class="lbl">Personal<small>Name, photo, date of birth</small></span>
                <i class="bi bi-chevron-right chev"></i>
            </button>
            <button class="row" data-open="professional">
                <span class="ic" style="background:#eae7ff;color:#5b21b6;"><i class="bi bi-briefcase-fill"></i></span>
                <span class="lbl">Professional<small>Title, specialty, credentials</small></span>
                <i class="bi bi-chevron-right chev"></i>
            </button>
            <button class="row" data-open="contact">
                <span class="ic" style="background:#d7f5f0;color:#0f766e;"><i class="bi bi-telephone-fill"></i></span>
                <span class="lbl">Contact<small>Phone, address</small></span>
                <i class="bi bi-chevron-right chev"></i>
            </button>
        </div>

        <div class="group-label">Security</div>
        <div class="list">
            <button class="row" data-open="security">
                <span class="ic" style="background:#fef0d9;color:#b45309;"><i class="bi bi-shield-lock-fill"></i></span>
                <span class="lbl">Password<small>Change your sign-in password</small></span>
                <i class="bi bi-chevron-right chev"></i>
            </button>
        </div>

        <div class="group-label">Session</div>
        <div class="list">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="row">
                    <span class="ic" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-box-arrow-right"></i></span>
                    <span class="lbl" style="color:#dc2626;">Sign out</span>
                </button>
            </form>
        </div>

        <div style="text-align:center;color:var(--muted);font-size:.72rem;padding:1.4rem 0 .5rem;">
            OpenHIMS2 · {{ $user->email }}
        </div>
    </div>
</div>

{{-- ══════════════════════ PERSONAL ══════════════════════ --}}
<div class="screen" id="screen-personal">
    <div class="appbar">
        <button class="iconbtn" data-back aria-label="Back"><i class="bi bi-chevron-left"></i></button>
        <div class="title">Personal</div>
        <button class="save" form="formPersonal" type="submit">Save</button>
    </div>
    <div class="scroll">
        <form class="form-wrap" id="formPersonal" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="file" id="photoInput" name="profile_image" accept="image/jpeg,image/png,image/webp" class="d-none">

            @if($errors->hasAny(['name','email','dob','gender','bio','profile_image']))
                <div class="alert-inline">
                    @foreach($errors->only(['name','email','dob','gender','bio','profile_image']) as $msgs)
                        @foreach($msgs as $m)<div>{{ $m }}</div>@endforeach
                    @endforeach
                </div>
            @endif

            <div class="photo-row">
                <div class="pv" id="personalAv">
                    @if($user->profileImageUrl())
                        <img src="{{ $user->profileImageUrl() }}" alt="Photo">
                    @else
                        {{ $initial }}
                    @endif
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="pickPhoto">
                    <i class="bi bi-camera me-1"></i>Change photo
                </button>
            </div>

            <div class="field">
                <label class="form-label">Full name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required maxlength="255">
            </div>
            <div class="field">
                <label class="form-label">Email address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required maxlength="255">
            </div>
            <div class="row g-2" style="margin:0 -.35rem;">
                <div class="col-6" style="padding:0 .35rem;">
                    <div class="field">
                        <label class="form-label">Date of birth</label>
                        <input type="date" name="dob" class="form-control" value="{{ old('dob', $user->dob?->format('Y-m-d')) }}">
                    </div>
                </div>
                <div class="col-6" style="padding:0 .35rem;">
                    <div class="field">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">—</option>
                            <option value="male"   {{ old('gender', $user->gender)==='male'   ? 'selected':'' }}>Male</option>
                            <option value="female" {{ old('gender', $user->gender)==='female' ? 'selected':'' }}>Female</option>
                            <option value="other"  {{ old('gender', $user->gender)==='other'  ? 'selected':'' }}>Other</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="field">
                <label class="form-label">Bio / about me</label>
                <textarea name="bio" rows="4" class="form-control" maxlength="1000" id="bioBox"
                          placeholder="Write a short bio…">{{ old('bio', $user->bio) }}</textarea>
                <div class="hint text-end" id="bioCount">{{ strlen(old('bio', $user->bio ?? '')) }}/1000</div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 mt-1"><i class="bi bi-check-lg me-1"></i>Save changes</button>
        </form>
    </div>
</div>

{{-- ══════════════════════ PROFESSIONAL ══════════════════════ --}}
<div class="screen" id="screen-professional">
    <div class="appbar">
        <button class="iconbtn" data-back aria-label="Back"><i class="bi bi-chevron-left"></i></button>
        <div class="title">Professional</div>
        <button class="save" form="formPro" type="submit">Save</button>
    </div>
    <div class="scroll">
        <form class="form-wrap" id="formPro" action="{{ route('profile.update') }}" method="POST">
            @csrf
            <input type="hidden" name="name"  value="{{ $user->name }}">
            <input type="hidden" name="email" value="{{ $user->email }}">

            @if($errors->hasAny(['designation','specialty','qualification','registration_no']))
                <div class="alert-inline">
                    @foreach($errors->only(['designation','specialty','qualification','registration_no']) as $msgs)
                        @foreach($msgs as $m)<div>{{ $m }}</div>@endforeach
                    @endforeach
                </div>
            @endif

            <div class="field">
                <label class="form-label">Title</label>
                <select name="designation" class="form-select">
                    <option value="">— None —</option>
                    @foreach(['Dr.','Prof.','Mr.','Mrs.','Ms.','Rev.'] as $d)
                        <option value="{{ $d }}" {{ old('designation', $user->designation)===$d ? 'selected':'' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="form-label">Specialty / role</label>
                <input type="text" name="specialty" class="form-control" maxlength="100"
                       placeholder="e.g. General Medicine, Staff Nurse…" value="{{ old('specialty', $user->specialty) }}">
            </div>
            <div class="field">
                <label class="form-label">Qualifications</label>
                <input type="text" name="qualification" class="form-control" maxlength="200"
                       placeholder="e.g. MBBS, MD (Medicine)" value="{{ old('qualification', $user->qualification) }}">
            </div>
            <div class="field">
                <label class="form-label">Registration no.</label>
                <input type="text" name="registration_no" class="form-control" maxlength="50"
                       placeholder="SLMC / professional reg." value="{{ old('registration_no', $user->registration_no) }}">
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 mt-1"><i class="bi bi-check-lg me-1"></i>Save changes</button>
        </form>
    </div>
</div>

{{-- ══════════════════════ CONTACT ══════════════════════ --}}
<div class="screen" id="screen-contact">
    <div class="appbar">
        <button class="iconbtn" data-back aria-label="Back"><i class="bi bi-chevron-left"></i></button>
        <div class="title">Contact</div>
        <button class="save" form="formContact" type="submit">Save</button>
    </div>
    <div class="scroll">
        <form class="form-wrap" id="formContact" action="{{ route('profile.update') }}" method="POST">
            @csrf
            <input type="hidden" name="name"  value="{{ $user->name }}">
            <input type="hidden" name="email" value="{{ $user->email }}">

            @if($errors->hasAny(['phone','address']))
                <div class="alert-inline">
                    @foreach($errors->only(['phone','address']) as $msgs)
                        @foreach($msgs as $m)<div>{{ $m }}</div>@endforeach
                    @endforeach
                </div>
            @endif

            <div class="field">
                <label class="form-label">Phone / mobile</label>
                <input type="tel" name="phone" class="form-control" maxlength="20"
                       placeholder="+94 77 000 0000" value="{{ old('phone', $user->phone) }}">
            </div>
            <div class="field">
                <label class="form-label">Residential address</label>
                <textarea name="address" rows="3" class="form-control" maxlength="500"
                          placeholder="No., Street, City, Province…">{{ old('address', $user->address) }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 mt-1"><i class="bi bi-check-lg me-1"></i>Save changes</button>
        </form>
    </div>
</div>

{{-- ══════════════════════ SECURITY ══════════════════════ --}}
<div class="screen" id="screen-security">
    <div class="appbar">
        <button class="iconbtn" data-back aria-label="Back"><i class="bi bi-chevron-left"></i></button>
        <div class="title">Password</div>
        <button class="save" form="formPwd" type="submit">Save</button>
    </div>
    <div class="scroll">
        <form class="form-wrap" id="formPwd" action="{{ route('profile.password') }}" method="POST">
            @csrf

            @if($errors->hasAny(['current_password','password']))
                <div class="alert-inline">
                    @foreach($errors->only(['current_password','password']) as $msgs)
                        @foreach($msgs as $m)<div>{{ $m }}</div>@endforeach
                    @endforeach
                </div>
            @endif

            <div class="field">
                <label class="form-label">Current password</label>
                <div class="pwd-wrap">
                    <input type="password" name="current_password" id="curPwd" class="form-control" autocomplete="current-password">
                    <button type="button" class="toggle" data-target="curPwd"><i class="bi bi-eye-fill"></i></button>
                </div>
            </div>
            <div class="field">
                <label class="form-label">New password</label>
                <div class="pwd-wrap">
                    <input type="password" name="password" id="newPwd" class="form-control" minlength="8"
                           autocomplete="new-password" oninput="checkStrength(this.value)">
                    <button type="button" class="toggle" data-target="newPwd"><i class="bi bi-eye-fill"></i></button>
                </div>
                <div class="strength-track"><div class="strength-fill" id="sFill"></div></div>
                <div class="hint" id="sLabel"></div>
            </div>
            <div class="field">
                <label class="form-label">Confirm new password</label>
                <div class="pwd-wrap">
                    <input type="password" name="password_confirmation" id="confPwd" class="form-control" minlength="8"
                           autocomplete="new-password" oninput="checkMatch()">
                    <button type="button" class="toggle" data-target="confPwd"><i class="bi bi-eye-fill"></i></button>
                </div>
                <div class="hint" id="mLabel"></div>
            </div>
            <div class="alert-inline" style="background:#fff8f0;border-color:#fed7aa;color:#92400e;">
                <i class="bi bi-info-circle-fill me-1"></i>Minimum <strong>8 characters</strong>. Mix cases, numbers and symbols.
            </div>
            <button type="submit" class="btn btn-warning w-100 py-2 fw-semibold"><i class="bi bi-shield-lock-fill me-1"></i>Update password</button>
        </form>
    </div>
</div>

<script>
// ── Push navigation ──
let current = null;
function openScreen(name){
    const el = document.getElementById('screen-' + name);
    if(!el) return;
    el.classList.add('open');
    current = name;
    history.pushState({screen:name}, '');
}
function closeScreen(){
    if(current){
        document.getElementById('screen-' + current).classList.remove('open');
        current = null;
    }
}
document.querySelectorAll('[data-open]').forEach(b =>
    b.addEventListener('click', () => openScreen(b.dataset.open)));
document.querySelectorAll('[data-back]').forEach(b =>
    b.addEventListener('click', () => history.back()));
window.addEventListener('popstate', () => closeScreen());

// ── Photo picker + preview ──
const photoInput = document.getElementById('photoInput');
document.getElementById('heroCam').addEventListener('click', () => { openScreen('personal'); photoInput.click(); });
document.getElementById('pickPhoto').addEventListener('click', () => photoInput.click());
photoInput.addEventListener('change', function(){
    const f = this.files[0]; if(!f) return;
    const r = new FileReader();
    r.onload = e => {
        const img = '<img src="'+e.target.result+'" alt="Preview">';
        document.getElementById('heroAv').innerHTML = img;
        document.getElementById('personalAv').innerHTML = img;
    };
    r.readAsDataURL(f);
});

// ── Bio counter ──
const bio = document.getElementById('bioBox');
bio && bio.addEventListener('input', () => document.getElementById('bioCount').textContent = bio.value.length + '/1000');

// ── Show / hide password ──
document.querySelectorAll('.toggle').forEach(btn => btn.addEventListener('click', function(){
    const inp = document.getElementById(this.dataset.target), ic = this.querySelector('i');
    if(inp.type === 'password'){ inp.type='text'; ic.className='bi bi-eye-slash-fill'; }
    else { inp.type='password'; ic.className='bi bi-eye-fill'; }
}));

// ── Password strength / match ──
function checkStrength(v){
    const fill = document.getElementById('sFill'), label = document.getElementById('sLabel');
    if(!v){ fill.style.width='0'; label.textContent=''; return; }
    let s=0;
    if(v.length>=8)s++; if(v.length>=12)s++;
    if(/[A-Z]/.test(v)&&/[a-z]/.test(v))s++; if(/\d/.test(v))s++; if(/[^A-Za-z0-9]/.test(v))s++;
    const l=[{w:'20%',c:'#ef4444',t:'Very weak'},{w:'40%',c:'#f97316',t:'Weak'},
             {w:'60%',c:'#eab308',t:'Fair'},{w:'80%',c:'#22c55e',t:'Strong'},{w:'100%',c:'#16a34a',t:'Very strong'}][Math.min(s-1,4)]||{w:'20%',c:'#ef4444',t:'Very weak'};
    fill.style.width=l.w; fill.style.background=l.c; label.style.color=l.c; label.textContent=l.t; checkMatch();
}
function checkMatch(){
    const n=document.getElementById('newPwd').value, c=document.getElementById('confPwd').value, l=document.getElementById('mLabel');
    if(!c){ l.textContent=''; return; }
    if(n===c){ l.style.color='#16a34a'; l.textContent='✓ Passwords match'; }
    else { l.style.color='#ef4444'; l.textContent='✗ Passwords do not match'; }
}

// ── Auto-open the screen that has validation errors, or a #hash ──
(function(){
    @if($errors->hasAny(['name','email','dob','gender','bio','profile_image'])) openScreen('personal');
    @elseif($errors->hasAny(['designation','specialty','qualification','registration_no'])) openScreen('professional');
    @elseif($errors->hasAny(['phone','address'])) openScreen('contact');
    @elseif($errors->hasAny(['current_password','password'])) openScreen('security');
    @endif
    const h = location.hash;
    if(h === '#security' || h === '#tab-password') openScreen('security');
})();

// ── Auto-dismiss flash toast ──
const flash = document.getElementById('flash');
if(flash) setTimeout(() => { flash.style.transition='opacity .4s'; flash.style.opacity='0';
    setTimeout(()=>flash.remove(),400); }, 3200);
</script>
</body>
</html>
