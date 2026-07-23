<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>ESMS &mdash; Sign In</title>
    <meta name="theme-color" content="#1c3561">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <style>
        :root {
            --brand:      #1c3561;
            --brand-2:    #1c3f74;
            --teal:       #0e7490;
            --grad: linear-gradient(145deg, #14294d 0%, #1c3f74 52%, #0e7490 120%);
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--grad);
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }

        /* ── Splash screen ──────────────────────────────────────────────── */
        #splash {
            position: fixed; inset: 0; z-index: 2000;
            background: var(--grad);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 1.25rem;
            transition: opacity .5s ease, visibility .5s ease;
        }
        #splash.hide { opacity: 0; visibility: hidden; }
        .splash-logo {
            width: 96px; height: 96px; border-radius: 26px;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.22);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 18px 45px rgba(0,0,0,.28);
            animation: pop .6s cubic-bezier(.2,.8,.2,1) both;
        }
        .splash-logo i { font-size: 52px; color: #fff; line-height: 1; }
        .splash-name {
            color: #fff; font-weight: 800; letter-spacing: .04em;
            font-size: 1.6rem; margin: 0;
            animation: rise .6s .12s cubic-bezier(.2,.8,.2,1) both;
        }
        .splash-sub {
            color: rgba(255,255,255,.75); font-size: .82rem; margin: -.4rem 0 0;
            animation: rise .6s .2s cubic-bezier(.2,.8,.2,1) both;
        }
        .splash-bar {
            width: 132px; height: 4px; border-radius: 4px;
            background: rgba(255,255,255,.2); overflow: hidden; margin-top: .5rem;
        }
        .splash-bar::before {
            content: ''; display: block; height: 100%; width: 40%;
            background: #fff; border-radius: 4px;
            animation: slide 1.1s ease-in-out infinite;
        }

        @keyframes pop  { from { transform: scale(.6); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        @keyframes rise { from { transform: translateY(12px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        @keyframes slide { 0% { transform: translateX(-120%); } 100% { transform: translateX(330%); } }

        /* ── Layout shell ───────────────────────────────────────────────── */
        .auth {
            display: flex; min-height: 100vh; min-height: 100dvh;
        }

        /* Left brand panel (desktop only) */
        .brand-panel {
            flex: 1 1 0; position: relative; overflow: hidden;
            color: #fff; padding: 3.5rem;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .brand-panel::before {
            content: ''; position: absolute; top: -12%; right: -8%;
            width: 420px; height: 420px; border-radius: 50%;
            background: rgba(255,255,255,.07);
        }
        .brand-panel::after {
            content: ''; position: absolute; bottom: -18%; left: -10%;
            width: 300px; height: 300px; border-radius: 50%;
            background: rgba(255,255,255,.05);
        }
        .brand-panel > * { position: relative; z-index: 1; }

        .bp-logo {
            width: 58px; height: 58px; border-radius: 16px;
            background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22);
            display: flex; align-items: center; justify-content: center;
        }
        .bp-logo i { font-size: 32px; color: #fff; line-height: 1; }
        .bp-hero h1 { font-weight: 800; font-size: 2.4rem; line-height: 1.1; margin: 0 0 .75rem; }
        .bp-hero p  { color: rgba(255,255,255,.82); font-size: 1.02rem; max-width: 30ch; margin: 0; }
        .bp-features { list-style: none; padding: 0; margin: 1.75rem 0 0; display: grid; gap: .85rem; }
        .bp-features li { display: flex; align-items: center; gap: .8rem; font-size: .94rem; color: rgba(255,255,255,.9); }
        .bp-features .fic {
            width: 2.1rem; height: 2.1rem; border-radius: 9px; flex-shrink: 0;
            background: rgba(255,255,255,.12); display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
        }
        .bp-foot { font-size: .78rem; color: rgba(255,255,255,.6); }

        /* Right form panel */
        .form-panel {
            width: 480px; max-width: 100%; background: #fff;
            display: flex; align-items: center; justify-content: center;
            padding: 2.5rem;
        }
        .form-inner { width: 100%; max-width: 360px; }

        .mobile-brand { display: none; }

        .form-inner h2 { font-weight: 800; font-size: 1.55rem; margin: 0 0 .25rem; color: #0f172a; }
        .form-inner .lead-sub { color: #64748b; font-size: .9rem; margin: 0 0 1.6rem; }

        .field { margin-bottom: 1.1rem; }
        .field label { font-weight: 600; font-size: .82rem; color: #334155; margin-bottom: .35rem; display: block; }
        .input-wrap {
            display: flex; align-items: center; gap: .1rem;
            border: 1.5px solid #e2e8f0; border-radius: .7rem;
            background: #f8fafc; transition: border-color .15s, background .15s, box-shadow .15s;
        }
        .input-wrap:focus-within {
            border-color: var(--brand-2); background: #fff;
            box-shadow: 0 0 0 4px rgba(28,63,116,.1);
        }
        .input-wrap .ic { padding: 0 .1rem 0 .85rem; color: #94a3b8; font-size: 1.05rem; }
        .input-wrap input {
            flex: 1; border: 0; background: transparent; outline: none;
            padding: .72rem .5rem; font-size: .95rem; color: #0f172a; min-width: 0;
        }
        .input-wrap input::placeholder { color: #cbd5e1; }
        .input-wrap.is-invalid { border-color: #ef4444; background: #fff; }
        .toggle-pw {
            border: 0; background: transparent; color: #94a3b8; cursor: pointer;
            padding: 0 .85rem; font-size: 1.05rem; display: flex; align-items: center;
        }
        .toggle-pw:hover { color: var(--brand-2); }

        .btn-signin {
            width: 100%; border: 0; border-radius: .7rem; color: #fff;
            padding: .8rem 1rem; font-weight: 700; font-size: .98rem; cursor: pointer;
            background: linear-gradient(135deg, var(--brand-2) 0%, var(--teal) 100%);
            box-shadow: 0 10px 24px rgba(14,116,144,.28);
            transition: transform .12s ease, box-shadow .12s ease, filter .12s ease;
        }
        .btn-signin:hover { filter: brightness(1.05); box-shadow: 0 12px 30px rgba(14,116,144,.35); }
        .btn-signin:active { transform: translateY(1px); }

        .form-alert {
            display: flex; align-items: flex-start; gap: .55rem;
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: .65rem; padding: .65rem .8rem; font-size: .85rem; margin-bottom: 1.1rem;
        }
        .form-foot { text-align: center; color: #94a3b8; font-size: .76rem; margin-top: 1.6rem; }

        /* ── Mobile ─────────────────────────────────────────────────────── */
        @media (max-width: 991.98px) {
            .brand-panel { display: none; }
            .auth { flex-direction: column; }
            .form-panel {
                width: 100%; flex: 1; align-items: flex-start;
                background: transparent; padding: 0;
            }
            .form-inner {
                max-width: 440px; margin: 0 auto; width: 100%;
                min-height: 100dvh; display: flex; flex-direction: column; justify-content: flex-start;
            }
            /* Gradient header with the logo */
            .mobile-brand {
                display: flex; flex-direction: column; align-items: center; gap: .6rem;
                padding: 3rem 1.5rem 2.4rem; color: #fff; text-align: center;
            }
            .mobile-brand .mb-logo {
                width: 68px; height: 68px; border-radius: 19px;
                background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.24);
                display: flex; align-items: center; justify-content: center;
                box-shadow: 0 14px 34px rgba(0,0,0,.25);
            }
            .mobile-brand .mb-logo i { font-size: 38px; color: #fff; line-height: 1; }
            .mobile-brand h1 { font-weight: 800; font-size: 1.5rem; margin: .3rem 0 0; letter-spacing: .02em; }
            .mobile-brand p  { font-size: .8rem; color: rgba(255,255,255,.8); margin: 0; }

            /* White sheet that holds the form */
            .form-sheet {
                background: #fff; border-radius: 1.5rem 1.5rem 0 0;
                padding: 2rem 1.6rem calc(2rem + env(safe-area-inset-bottom));
                flex: 1; box-shadow: 0 -8px 30px rgba(0,0,0,.12);
            }
            .form-inner h2 { font-size: 1.4rem; }
        }

        /* Desktop: the sheet is just a transparent pass-through */
        @media (min-width: 992px) {
            .form-sheet { width: 100%; }
        }

        @media (prefers-reduced-motion: reduce) {
            .splash-logo, .splash-name, .splash-sub { animation: none; }
            .splash-bar::before { animation-duration: 2s; }
        }
    </style>
</head>

<body>

    {{-- ── Splash ──────────────────────────────────────────────────────── --}}
    <div id="splash">
        <div class="splash-logo"><i class="bi bi-heart-pulse-fill"></i></div>
        <h1 class="splash-name">ESMS</h1>
        <p class="splash-sub">TH Badulla</p>
        <div class="splash-bar"></div>
    </div>

    <div class="auth">

        {{-- ── Brand panel (desktop) ──────────────────────────────────── --}}
        <aside class="brand-panel">
            <div class="bp-logo"><i class="bi bi-heart-pulse-fill"></i></div>

            <div class="bp-hero">
                <h1>ESMS<br><span style="font-weight:600;font-size:1.4rem;opacity:.85;">TH Badulla</span></h1>
                <p>Health Information Management System for coordinated, coded and connected clinical care.</p>

                <ul class="bp-features">
                    <li><span class="fic"><i class="bi bi-shield-lock"></i></span>Secure clinical records</li>
                    <li><span class="fic"><i class="bi bi-clipboard2-pulse"></i></span>Surgery register &amp; reports</li>
                    <li><span class="fic"><i class="bi bi-diagram-3"></i></span>FHIR interoperability</li>
                </ul>
            </div>

            <div class="bp-foot">&copy; {{ date('Y') }} ESMS · Teaching Hospital Badulla</div>
        </aside>

        {{-- ── Form panel ─────────────────────────────────────────────── --}}
        <main class="form-panel">
            <div class="form-inner">

                {{-- Mobile-only gradient header --}}
                <div class="mobile-brand">
                    <div class="mb-logo"><i class="bi bi-heart-pulse-fill"></i></div>
                    <h1>ESMS</h1>
                    <p>TH Badulla · Health Information System</p>
                </div>

                <div class="form-sheet">
                    <h2>Welcome back</h2>
                    <p class="lead-sub">Sign in to continue to your dashboard.</p>

                    @if($errors->any() || session('error'))
                        <div class="form-alert">
                            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                            <span>{{ $errors->first() ?: session('error') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}">
                        @csrf

                        <div class="field">
                            <label for="email">Email address</label>
                            <div class="input-wrap @error('email') is-invalid @enderror">
                                <span class="ic"><i class="bi bi-envelope"></i></span>
                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                       placeholder="you@hospital.lk" required autofocus autocomplete="username">
                            </div>
                        </div>

                        <div class="field">
                            <label for="password">Password</label>
                            <div class="input-wrap">
                                <span class="ic"><i class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password"
                                       placeholder="••••••••" required autocomplete="current-password">
                                <button type="button" class="toggle-pw" id="togglePw"
                                        aria-label="Show password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn-signin">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                        </button>
                    </form>

                    <p class="form-foot">Protected system · authorised staff only</p>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Splash: show once per browser session, then fade to the login.
        (function () {
            var splash = document.getElementById('splash');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (sessionStorage.getItem('esms_splashed')) {
                splash.classList.add('hide');           // already seen — skip straight in
                return;
            }
            var delay = reduce ? 400 : 1500;
            window.setTimeout(function () {
                splash.classList.add('hide');
                sessionStorage.setItem('esms_splashed', '1');
            }, delay);
        })();

        // Password visibility toggle.
        (function () {
            var btn = document.getElementById('togglePw');
            var pw  = document.getElementById('password');
            btn.addEventListener('click', function () {
                var show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</body>

</html>
