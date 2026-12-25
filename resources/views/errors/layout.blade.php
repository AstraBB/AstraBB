<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=astrabb">
    <title>@yield('code') – @yield('title') – AstraBB</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('obb_theme');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --bg: #f8fafd;
            --surface: #ffffff;
            --surface-sub: #f7f9fc;
            --border: #e5edf5;
            --ink: #061b31;
            --muted: #50617a;
            --brand: #00a6f4;
            --brand-hover: #4026e8;
            --ov1-logo-ink: #061b31;
            --ov1-logo-accent: #00a6f4;
            --ov1-logo-dot: #00bcff;
        }
        html.dark, [data-theme="dark"] {
            --bg: #0b1120;
            --surface: #111827;
            --surface-sub: #162033;
            --border: #29364A;
            --ink: #F1F5F9;
            --muted: #A7B4CA;
            --brand: #00bcff;
            --brand-hover: #74d4ff;
            --ov1-logo-ink: #F1F5F9;
            --ov1-logo-accent: #00bcff;
            --ov1-logo-dot: #00bcff;
        }
        * { box-sizing: border-box; }
        .h-7 { height: 28px; }
        .w-auto { width: auto; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--bg);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
        }
        .card-top {
            height: 3px;
            background: linear-gradient(90deg, #00a6f4 0%, #00d4ff 48%, #00bcff 82%, #f9b900 100%);
        }
        .card-head {
            padding: 22px 28px;
            border-bottom: 1px dashed var(--border);
            background: var(--surface-sub);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .code-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            padding: 4px 10px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--brand) 14%, transparent);
            color: var(--brand);
            border: 1px solid color-mix(in srgb, var(--brand) 32%, transparent);
        }
        .card-body {
            padding: 28px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 26px;
            font-weight: 600;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }
        p {
            margin: 0 0 24px;
            font-size: 14.5px;
            line-height: 1.6;
            color: var(--muted);
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 38px;
            padding: 0 16px;
            border-radius: 5px;
            font-size: 13.5px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }
        .btn-primary {
            background: var(--brand);
            color: #ffffff;
            border: 1px solid var(--brand);
        }
        .btn-primary:hover { background: var(--brand-hover); border-color: var(--brand-hover); }
        .btn-secondary {
            background: var(--surface-sub);
            color: var(--ink);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover { border-color: var(--brand); color: var(--brand); }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        .foot {
            margin-top: 18px;
            font-size: 12px;
            color: var(--muted);
        }
        @media (prefers-reduced-motion: reduce) {
            .btn { transition: none; }
        }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="card-top"></div>
        <div class="card-head">
            <a href="/" style="display:inline-flex;align-items:center;text-decoration:none;" aria-label="Zur AstraBB Startseite">
                @include('partials.astrabb-logo-svg', ['class' => 'h-7 w-auto'])
            </a>
            <span class="code-pill">HTTP @yield('code')</span>
        </div>
        <div class="card-body">
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <div class="actions">
                <a href="/" class="btn btn-primary">Zur Forenübersicht</a>
                @yield('extra_actions')
                <button type="button" onclick="if (history.length > 1) { history.back(); } else { window.location.href = '/'; }" class="btn btn-secondary">Zurück</button>
            </div>
        </div>
    </main>
    <div class="foot">Powered by AstraBB {{ config('astrabb.version') }}</div>
</body>
</html>
