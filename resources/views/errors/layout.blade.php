<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0a1f3c">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <style>
        :root {
            color-scheme: light;
            --navy: #0a1f3c;
            --navy-soft: #143257;
            --accent: #2f7bf6;
            --muted: #5b6b82;
            --line: #e2e8f0;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background:
                radial-gradient(60% 70% at 85% 0%, rgba(47, 123, 246, 0.28), transparent 62%),
                radial-gradient(50% 60% at 0% 100%, rgba(47, 123, 246, 0.16), transparent 65%),
                var(--navy);
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .error-shell { width: 100%; max-width: 560px; }

        .error-card {
            padding: clamp(28px, 6vw, 44px);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 24px 60px rgba(4, 14, 30, 0.45);
            text-align: center;
        }

        .error-mark {
            display: grid;
            place-items: center;
            width: 52px;
            height: 52px;
            margin: 0 auto 18px;
            border-radius: 16px;
            background: linear-gradient(145deg, var(--navy-soft), var(--navy));
            color: #fff;
        }

        .error-mark svg { width: 26px; height: 26px; }

        .error-eyebrow {
            margin: 0 0 6px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .error-code {
            margin: 0;
            color: var(--accent);
            font-size: clamp(46px, 12vw, 64px);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        .error-heading {
            margin: 10px 0 8px;
            font-size: clamp(20px, 4vw, 24px);
            line-height: 1.3;
        }

        .error-text {
            margin: 0 auto;
            max-width: 40ch;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.7;
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 24px;
        }

        .error-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 10px 20px;
            border: 1px solid transparent;
            border-radius: 10px;
            background: var(--accent);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .error-button:hover { background: #1f63d6; }

        .error-button.is-ghost {
            border-color: var(--line);
            background: #fff;
            color: var(--navy);
        }

        .error-button.is-ghost:hover { background: #f4f7fb; }

        .error-foot {
            margin: 18px 0 0;
            color: rgba(255, 255, 255, 0.62);
            font-size: 12px;
            text-align: center;
        }

        @media (prefers-reduced-motion: no-preference) {
            .error-card { animation: error-rise 240ms ease-out; }
        }

        @keyframes error-rise {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: none; }
        }
    </style>
</head>
<body>
    <main class="error-shell">
        <div class="error-card">
            <span class="error-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3l7 3v5c0 4.4-3 8.3-7 10-4-1.7-7-5.6-7-10V6l7-3z"></path>
                    <path d="M9.5 12.5l1.8 1.8 3.4-3.6"></path>
                </svg>
            </span>

            <p class="error-eyebrow">@yield('eyebrow', 'Kesalahan')</p>
            <p class="error-code">@yield('code')</p>
            <h1 class="error-heading">@yield('heading')</h1>
            <p class="error-text">@yield('message')</p>

            <div class="error-actions">
                @yield('actions')
                <a href="{{ url('/') }}" class="error-button {{ trim($__env->yieldContent('actions')) !== '' ? 'is-ghost' : '' }}">
                    Kembali ke Beranda
                </a>
            </div>
        </div>

        <p class="error-foot">{{ config('app.name') }} · Panel Persetujuan Digital</p>
    </main>
</body>
</html>