<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Wartungsmodus – {{ $obbSettings['board_title'] ?? 'AstraBB' }}</title>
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
            --dot: #d9e5f1;
            --surface: #ffffff;
            --surface-sub: #f7f9fc;
            --border: #e5edf5;
            --border-strong: #d4dee9;
            --ink: #061b31;
            --muted: #50617a;
            --sky-400: #00bcff;
            --sky-300: #74d4ff;
            --sky-700: #0069a8;
            --pill-bg: #fff7e6;
            --pill-border: #fde0a3;
            --pill-fg: #9a5500;
            --shadow: 0 5px 14px 0 rgba(0, 55, 112, 0.08), 0 2px 8px 0 rgba(0, 59, 137, 0.05);
            --ov1-logo-ink: #061b31;
            --ov1-logo-accent: #00bcff;
            --ov1-logo-dot: #00bcff;
        }
        html.dark, [data-theme="dark"] {
            --bg: #0b1120;
            --dot: #1c2840;
            --surface: #152033;
            --surface-sub: #0f172a;
            --border: #32415a;
            --border-strong: #3f516e;
            --ink: #f1f5f9;
            --muted: #b4c2d7;
            --pill-bg: rgba(245, 158, 11, 0.14);
            --pill-border: rgba(245, 158, 11, 0.36);
            --pill-fg: #fbbf24;
            --shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
            --ov1-logo-ink: #f1f5f9;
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
            background-color: var(--bg);
            background-image: radial-gradient(var(--dot) 1px, transparent 1px);
            background-size: 22px 22px;
            color: var(--ink);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .card-head {
            padding: 20px 26px;
            border-bottom: 1px dashed var(--border);
            background: var(--surface-sub);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--pill-bg);
            color: var(--pill-fg);
            border: 1px solid var(--pill-border);
            white-space: nowrap;
        }
        .pill i {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
            display: inline-block;
        }
        .card-body {
            padding: 28px 26px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: -0.025em;
            line-height: 1.25;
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
            gap: 8px;
            height: 38px;
            padding: 0 18px;
            border-radius: 5px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 150ms cubic-bezier(0.2, 0, 0, 1), border-color 150ms cubic-bezier(0.2, 0, 0, 1);
        }
        .btn-primary {
            background: var(--sky-400);
            color: #061b31;
            border: 1px solid var(--sky-400);
        }
        .btn-primary:hover {
            background: var(--sky-300);
            border-color: var(--sky-300);
        }
        .btn:focus-visible {
            outline: 2px solid var(--sky-700);
            outline-offset: 2px;
        }
        .foot {
            margin-top: 18px;
            font-size: 12px;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="card-head">
            <span style="display:inline-flex;align-items:center;" aria-label="{{ $obbSettings['board_title'] ?? 'AstraBB' }}">
                @include('partials.astrabb-logo-svg', ['class' => 'h-7 w-auto'])
            </span>
            <span class="pill"><i></i> Wartungsmodus</span>
        </div>
        <div class="card-body">
            <h1>Wir sind gleich wieder da</h1>
            <p>{{ $message }}</p>
            <div class="actions">
                <a href="{{ route('login') }}" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                    <span>Administrator-Anmeldung</span>
                </a>
            </div>
        </div>
    </main>
    <div class="foot">{{ $obbSettings['board_title'] ?? 'AstraBB' }} · Powered by AstraBB {{ config('astrabb.version') }}</div>
</body>
</html>
