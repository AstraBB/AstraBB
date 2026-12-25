<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=astrabb">
    <title>@yield('title', 'Installation') – AstraBB</title>
    <style>
        :root {
            --ink: #061b31;
            --soft: #50617a;
            --muted: #64748d;
            --line: #e5edf5;
            --line-strong: #d4dee9;
            --bg: #f8fafd;
            --surface: #ffffff;
            --sky-400: #00bcff;
            --sky-300: #74d4ff;
            --sky-100: #dff2fe;
            --sky-50: #f0f9ff;
            --sky-700: #0069a8;
            --sky-800: #00598a;
            --danger: #b42331;
            --danger-bg: #fff5f6;
            --ok: #08734d;
            --ok-bg: #e6f9ef;
            --shadow: 0 5px 14px 0 rgba(0, 55, 112, .08), 0 2px 8px 0 rgba(0, 59, 137, .05);
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            color: var(--ink);
            background-color: var(--bg);
            background-image: radial-gradient(#d9e5f1 1px, transparent 1px);
            background-size: 22px 22px;
            -webkit-font-smoothing: antialiased;
        }
        .wrap { max-width: 820px; margin: 0 auto; padding: 20px 16px 48px; }
        .topbar {
            display: flex; align-items: center; justify-content: space-between; gap: 8px 12px; flex-wrap: wrap;
            background: var(--surface); border: 1px solid var(--line); border-radius: 8px;
            padding: 12px 18px; box-shadow: var(--shadow);
        }
        .topbar img { display: block; height: 34px; width: auto; }
        .topbar .brand-fallback { font-weight: 700; font-size: 20px; letter-spacing: -.02em; }
        .chip {
            display: inline-flex; align-items: center; gap: 6px; height: 26px; padding: 0 10px;
            border-radius: 999px; background: var(--sky-50); border: 1px solid var(--sky-100);
            color: var(--sky-700); font-size: 12px; font-weight: 600; white-space: nowrap;
        }
        .chip i { width: 7px; height: 7px; border-radius: 50%; background: var(--sky-400); display: inline-block; }
        .hero { padding: 28px 4px 18px; }
        .hero h1 { margin: 0; font-size: 28px; line-height: 34px; letter-spacing: -.025em; font-weight: 600; }
        .hero p { margin: 6px 0 0; color: var(--soft); font-size: 14.5px; max-width: 60ch; }
        .card {
            background: var(--surface); border: 1px solid var(--line); border-radius: 8px;
            box-shadow: var(--shadow); margin-top: 16px; overflow: hidden;
        }
        .card-head {
            display: flex; align-items: center; gap: 12px; padding: 14px 20px;
            border-bottom: 1px solid var(--line); background: #fcfdff;
        }
        .card-head h2 { margin: 0; font-size: 15px; font-weight: 600; letter-spacing: -.01em; }
        .card-head small { display: block; color: var(--muted); font-size: 12.5px; font-weight: 400; }
        .num {
            flex: none; width: 28px; height: 28px; border-radius: 6px; display: inline-flex;
            align-items: center; justify-content: center; font-weight: 700; font-size: 13px;
            background: var(--sky-400); color: var(--ink); font-variant-numeric: tabular-nums;
        }
        .card-body { padding: 20px; }
        .grid { display: grid; grid-template-columns: 1fr; gap: 14px 16px; }
        @media (min-width: 640px) { .grid.two { grid-template-columns: 1fr 1fr; } .span2 { grid-column: span 2; } }
        label.lbl { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        .hint { color: var(--muted); font-size: 12.5px; margin-top: 4px; }
        .input {
            width: 100%; height: 40px; padding: 0 12px; font: inherit; color: var(--ink);
            background: #fff; border: 1px solid var(--line-strong); border-radius: 5px;
            transition: border-color .15s cubic-bezier(.2, 0, 0, 1), box-shadow .15s cubic-bezier(.2, 0, 0, 1);
        }
        .input::placeholder { color: #94a3b8; }
        .input:hover { border-color: #b4c3d6; }
        .input:focus { outline: none; border-color: var(--sky-700); box-shadow: 0 0 0 3px rgba(0, 105, 168, .16); }
        .choice { display: grid; grid-template-columns: 1fr; gap: 10px; }
        @media (min-width: 560px) { .choice { grid-template-columns: 1fr 1fr; } }
        .choice label {
            position: relative; display: block; cursor: pointer; padding: 12px 14px 12px 42px;
            border: 1px solid var(--line-strong); border-radius: 6px; background: #fff;
            transition: border-color .15s, background .15s;
        }
        .choice label:hover { border-color: #b4c3d6; }
        .choice input { position: absolute; opacity: 0; pointer-events: none; }
        .choice .dot {
            position: absolute; left: 14px; top: 15px; width: 18px; height: 18px; border-radius: 50%;
            border: 2px solid var(--line-strong); background: #fff;
        }
        .choice input:checked ~ .dot { border-color: var(--sky-700); box-shadow: inset 0 0 0 4px #fff; background: var(--sky-700); }
        .choice label:has(input:checked) { border-color: var(--sky-700); background: var(--sky-50); }
        .choice input:focus-visible ~ .dot { outline: 2px solid var(--sky-700); outline-offset: 2px; }
        .choice b { display: block; font-size: 13.5px; font-weight: 600; }
        .choice span.sub { display: block; font-size: 12.5px; color: var(--muted); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 40px;
            padding: 0 18px; border-radius: 5px; border: 1px solid transparent; font: inherit;
            font-weight: 600; font-size: 13.5px; cursor: pointer; text-decoration: none; white-space: nowrap;
            transition: background .15s cubic-bezier(.2, 0, 0, 1), border-color .15s, transform .08s;
        }
        .btn-primary { background: var(--sky-400); border-color: var(--sky-400); color: var(--ink); }
        .btn-primary:hover { background: var(--sky-300); border-color: var(--sky-300); }
        .btn-primary:active { transform: translateY(1px); }
        .btn-primary[disabled] { background: #cfe9f7; border-color: #cfe9f7; color: #6b8299; cursor: not-allowed; }
        .btn-secondary { background: #fff; border-color: var(--line-strong); color: var(--sky-700); }
        .btn-secondary:hover { background: var(--sky-50); }
        .btn-lg { height: 46px; padding: 0 26px; font-size: 14.5px; }
        .btn:focus-visible, summary:focus-visible { outline: 2px solid var(--sky-700); outline-offset: 2px; }
        .alert {
            margin-top: 16px; padding: 12px 16px; border-radius: 6px; border: 1px solid #f6c9ce;
            background: var(--danger-bg); color: var(--danger); font-size: 13.5px;
        }
        .alert b { display: block; margin-bottom: 4px; }
        .alert ul { margin: 0; padding-left: 18px; }
        .checks summary {
            list-style: none; cursor: pointer; display: flex; align-items: center; gap: 12px;
            padding: 14px 20px; background: #fcfdff;
        }
        .checks summary::-webkit-details-marker { display: none; }
        .checks[open] summary { border-bottom: 1px solid var(--line); }
        .checks .title { font-weight: 600; font-size: 15px; letter-spacing: -.01em; flex: 1; }
        .checks .title small { display: block; font-weight: 400; font-size: 12.5px; color: var(--muted); }
        .badge { display: inline-flex; align-items: center; height: 24px; padding: 0 9px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge.ok { background: var(--ok-bg); color: var(--ok); }
        .badge.bad { background: #fee8eb; color: var(--danger); }
        .check-row { display: flex; align-items: center; gap: 12px; padding: 10px 20px; border-top: 1px solid #edf2f7; font-size: 13.5px; }
        .check-row:first-child { border-top: 0; }
        .check-row .ico { flex: none; width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: 12px; font-weight: 700; }
        .check-row .ico.ok { background: #00b261; }
        .check-row .ico.bad { background: var(--danger); }
        .check-row .detail { margin-left: auto; color: var(--muted); font-size: 12.5px; text-align: right; }
        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 18px; }
        .test-result { font-size: 13px; font-weight: 500; }
        .test-result.ok { color: var(--ok); }
        .test-result.bad { color: var(--danger); }
        .footer { text-align: center; color: var(--muted); font-size: 12.5px; margin-top: 22px; }
        .hidden { display: none !important; }
        code { background: var(--sky-50); border: 1px solid var(--sky-100); border-radius: 4px; padding: 1px 5px; font-size: 12.5px; }
        .overlay {
            position: fixed; inset: 0; z-index: 50; display: none; align-items: center; justify-content: center;
            background: rgba(248, 250, 253, .92); backdrop-filter: blur(3px);
        }
        .overlay.show { display: flex; }
        .overlay .box {
            width: min(420px, calc(100vw - 32px)); background: #fff; border: 1px solid var(--line);
            border-radius: 8px; padding: 28px 24px; text-align: center; box-shadow: var(--shadow);
        }
        .spinner {
            width: 38px; height: 38px; margin: 0 auto 16px; border-radius: 50%;
            border: 3px solid var(--sky-100); border-top-color: var(--sky-400); animation: spin .8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .bar { height: 6px; border-radius: 999px; background: var(--sky-100); overflow: hidden; margin-top: 16px; }
        .bar i { display: block; height: 100%; width: 8%; background: linear-gradient(90deg, #0084d1, var(--sky-400), var(--sky-300)); border-radius: 999px; transition: width .6s cubic-bezier(.2, 0, 0, 1); }
        @media (prefers-reduced-motion: reduce) { .spinner { animation-duration: 2s; } .bar i { transition: none; } }
    </style>
</head>
<body>
    <div class="wrap">
        <header class="topbar">
            @if (file_exists(public_path('images/astrabb-logo.png')))
                <img src="{{ asset('images/astrabb-logo.png') }}" alt="AstraBB">
            @else
                <span class="brand-fallback">AstraBB</span>
            @endif
            <span class="chip"><i></i> @yield('chip', 'Installation · Version ' . config('astrabb.version'))</span>
        </header>

        @yield('content')

        <p class="footer">AstraBB {{ config('astrabb.version') }} · Dieser Assistent sperrt sich nach der Installation automatisch.</p>
    </div>
    @stack('scripts')
</body>
</html>
