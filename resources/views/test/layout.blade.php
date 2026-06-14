<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nexora POS') — Dev Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:         #05050f;
            --bg2:        #080814;
            --surface:    #0d0d1f;
            --surface2:   #12122a;
            --surface3:   #16163a;
            --border:     rgba(255,255,255,0.07);
            --border2:    rgba(255,255,255,0.12);
            --accent:     #7c3aed;
            --accent2:    #a78bfa;
            --accent-glow:rgba(124,58,237,0.35);
            --cyan:       #06b6d4;
            --green:      #10b981;
            --green-dim:  rgba(16,185,129,0.1);
            --red:        #f87171;
            --red-dim:    rgba(248,113,113,0.1);
            --yellow:     #fbbf24;
            --yellow-dim: rgba(251,191,36,0.1);
            --blue:       #60a5fa;
            --blue-dim:   rgba(96,165,250,0.1);
            --text:       #e2e8f0;
            --text-muted: #64748b;
            --text-dim:   #334155;
            --radius:     14px;
            --font:       'Plus Jakarta Sans', system-ui, sans-serif;
            --mono:       'JetBrains Mono', monospace;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: var(--font);
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.6;
        }

        /* ════════════════════════════════════
           NOISE TEXTURE OVERLAY
           ════════════════════════════════════ */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.03'/%3E%3C/svg%3E");
            pointer-events: none;
            z-index: 0;
            opacity: 0.4;
        }

        /* ════════════════════════════════════
           ANIMATED GRADIENT ORB BACKGROUND
           ════════════════════════════════════ */
        body::after {
            content: '';
            position: fixed;
            top: -30%;
            left: -20%;
            width: 60%;
            height: 60%;
            background: radial-gradient(circle, rgba(124,58,237,0.08) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        /* ════════════════════════════════════
           NAVBAR
           ════════════════════════════════════ */
        .nav {
            position: sticky;
            top: 0;
            z-index: 100;
            height: 58px;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(8,8,20,0.85);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid var(--border);
            box-shadow: 0 1px 0 rgba(255,255,255,0.04), 0 4px 24px rgba(0,0,0,0.4);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 1rem;
            text-decoration: none;
            color: var(--text);
            letter-spacing: -0.02em;
        }

        .nav-brand-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 14px;
            color: white;
            box-shadow: 0 0 16px rgba(124,58,237,0.5), 0 2px 8px rgba(0,0,0,0.3);
            flex-shrink: 0;
            transition: box-shadow 0.2s;
        }
        .nav-brand:hover .nav-brand-icon {
            box-shadow: 0 0 28px rgba(124,58,237,0.7), 0 2px 8px rgba(0,0,0,0.3);
        }

        .nav-brand .badge {
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            background: linear-gradient(135deg, rgba(124,58,237,0.2), rgba(79,70,229,0.15));
            border: 1px solid rgba(124,58,237,0.3);
            color: var(--accent2);
        }

        .nav-links {
            display: flex;
            gap: 2px;
        }

        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 9px;
            transition: all 0.18s;
            border: 1px solid transparent;
        }
        .nav-links a:hover {
            color: var(--text);
            background: rgba(255,255,255,0.05);
            border-color: var(--border);
        }
        .nav-links a.active {
            color: white;
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            border-color: transparent;
            box-shadow: 0 4px 16px rgba(124,58,237,0.4);
        }

        /* ════════════════════════════════════
           STATUS BAR (below nav)
           ════════════════════════════════════ */
        .status-bar {
            background: linear-gradient(90deg, rgba(16,185,129,0.06), rgba(124,58,237,0.06));
            border-bottom: 1px solid var(--border);
            padding: 6px 2rem;
            display: flex;
            align-items: center;
            gap: 20px;
            font-size: 0.72rem;
            color: var(--text-muted);
            font-family: var(--mono);
        }
        .status-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: var(--green);
            box-shadow: 0 0 8px var(--green);
            animation: pulse-dot 2s ease-in-out infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; box-shadow: 0 0 8px #10b981; }
            50% { opacity: 0.6; box-shadow: 0 0 4px #10b981; }
        }
        .status-divider { color: var(--text-dim); }
        .status-tag {
            color: var(--accent2);
            background: rgba(124,58,237,0.08);
            border: 1px solid rgba(124,58,237,0.15);
            padding: 1px 8px;
            border-radius: 99px;
        }

        /* ════════════════════════════════════
           MAIN WRAPPER
           ════════════════════════════════════ */
        .main {
            max-width: 920px;
            margin: 0 auto;
            padding: 2.5rem 1.5rem 4rem;
            position: relative;
            z-index: 1;
        }

        /* ════════════════════════════════════
           PAGE HEADER
           ════════════════════════════════════ */
        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .page-header h1 {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text);
            letter-spacing: -0.03em;
            line-height: 1.2;
        }
        .page-header p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 6px;
            line-height: 1.5;
        }
        .page-header .http-badge {
            padding: 4px 14px;
            border-radius: 99px;
            font-family: var(--mono);
            font-size: 0.72rem;
            font-weight: 600;
            background: rgba(16,185,129,0.1);
            border: 1px solid rgba(16,185,129,0.25);
            color: var(--green);
            white-space: nowrap;
        }

        /* ════════════════════════════════════
           RESULT CARD
           ════════════════════════════════════ */
        .result-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 24px rgba(0,0,0,0.3), inset 0 1px 0 rgba(255,255,255,0.04);
            transition: border-color 0.2s;
        }
        .result-card:hover {
            border-color: var(--border2);
        }
        .result-card-header {
            padding: 0.875rem 1.25rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-muted);
            background: rgba(255,255,255,0.02);
        }
        .result-card-header .icon {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        .result-card-body {
            padding: 1.5rem;
        }

        /* ════════════════════════════════════
           STATUS BADGE
           ════════════════════════════════════ */
        .status-success {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--green-dim);
            border: 1px solid rgba(16,185,129,0.25);
            color: var(--green);
            padding: 5px 14px;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .status-success::before { content: '✓'; }

        .status-error {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--red-dim);
            border: 1px solid rgba(248,113,113,0.25);
            color: var(--red);
            padding: 5px 14px;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .status-error::before { content: '✕'; }

        /* ════════════════════════════════════
           INFO GRID
           ════════════════════════════════════ */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin-bottom: 1.5rem;
        }
        .info-item {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1rem 1.125rem;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
        }
        .info-item::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--accent), var(--cyan));
            opacity: 0;
            transition: opacity 0.2s;
        }
        .info-item:hover {
            border-color: var(--border2);
            background: var(--surface3);
        }
        .info-item:hover::before { opacity: 1; }

        .info-item label {
            font-size: 0.68rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            font-weight: 700;
            display: block;
            margin-bottom: 8px;
        }
        .info-item .value {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text);
            word-break: break-all;
            line-height: 1.4;
        }
        .info-item .value.mono {
            font-family: var(--mono);
            font-size: 0.78rem;
            color: var(--accent2);
        }
        .info-item .value.green { color: var(--green); }
        .info-item .value.blue  { color: var(--blue); }
        .info-item .value.cyan  { color: var(--cyan); }
        .info-item .value.yellow { color: var(--yellow); }

        /* ════════════════════════════════════
           TOKEN BOX
           ════════════════════════════════════ */
        .token-box {
            background: linear-gradient(135deg, rgba(124,58,237,0.08), rgba(79,70,229,0.05));
            border: 1px solid rgba(124,58,237,0.25);
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        .token-box::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(124,58,237,0.5), transparent);
        }
        .token-box label {
            font-size: 0.7rem;
            color: var(--accent2);
            text-transform: uppercase;
            letter-spacing: 0.12em;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }
        .token-value {
            font-family: var(--mono);
            font-size: 0.82rem;
            color: var(--green);
            word-break: break-all;
            line-height: 1.7;
            cursor: pointer;
            transition: all 0.2s;
            padding: 10px 14px;
            background: rgba(0,0,0,0.25);
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.06);
        }
        .token-value:hover {
            background: rgba(16,185,129,0.05);
            border-color: rgba(16,185,129,0.2);
        }
        .token-hint {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 10px;
            font-family: var(--mono);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .token-hint code {
            color: var(--accent2);
            background: rgba(124,58,237,0.1);
            padding: 1px 6px;
            border-radius: 4px;
        }

        /* ════════════════════════════════════
           BUTTONS
           ════════════════════════════════════ */
        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            font-family: var(--font);
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            letter-spacing: -0.01em;
        }
        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            color: #fff;
            box-shadow: 0 4px 16px rgba(124,58,237,0.4);
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(124,58,237,0.55);
        }
        .btn-primary:active { transform: translateY(0); }

        .btn-secondary {
            background: var(--surface2);
            color: var(--text);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover {
            border-color: rgba(124,58,237,0.4);
            color: var(--accent2);
            background: var(--surface3);
        }

        .btn-green {
            background: var(--green-dim);
            color: var(--green);
            border: 1px solid rgba(16,185,129,0.25);
        }
        .btn-green:hover {
            background: var(--green);
            color: #fff;
            box-shadow: 0 4px 16px rgba(16,185,129,0.4);
        }

        /* ════════════════════════════════════
           SECTION TITLE
           ════════════════════════════════════ */
        .section-title {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--text-muted);
            font-weight: 800;
            margin-bottom: 0.875rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* ════════════════════════════════════
           TABLE
           ════════════════════════════════════ */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }
        .data-table thead tr {
            background: rgba(255,255,255,0.02);
        }
        .data-table th {
            padding: 10px 16px;
            text-align: left;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-muted);
            font-weight: 800;
            border-bottom: 1px solid var(--border);
        }
        .data-table td {
            padding: 12px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            color: var(--text);
            vertical-align: top;
            transition: background 0.15s;
        }
        .data-table tr:hover td {
            background: rgba(255,255,255,0.025);
        }
        .data-table .mono {
            font-family: var(--mono);
            font-size: 0.75rem;
            color: var(--accent2);
        }

        /* ════════════════════════════════════
           PILL / CHIP
           ════════════════════════════════════ */
        .pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 99px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .pill-green  { background: var(--green-dim);  color: var(--green);  border: 1px solid rgba(16,185,129,0.2); }
        .pill-purple { background: rgba(124,58,237,0.12); color: var(--accent2); border: 1px solid rgba(124,58,237,0.2); }
        .pill-blue   { background: var(--blue-dim);   color: var(--blue);   border: 1px solid rgba(96,165,250,0.2); }
        .pill-yellow { background: var(--yellow-dim); color: var(--yellow); border: 1px solid rgba(251,191,36,0.2); }
        .pill-cyan   { background: rgba(6,182,212,0.1); color: var(--cyan); border: 1px solid rgba(6,182,212,0.2); }
        .pill-red    { background: var(--red-dim);    color: var(--red);    border: 1px solid rgba(248,113,113,0.2); }

        /* ════════════════════════════════════
           ALERT
           ════════════════════════════════════ */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-weight: 500;
        }
        .alert-info {
            background: var(--blue-dim);
            border: 1px solid rgba(96,165,250,0.2);
            color: var(--blue);
        }
        .alert-warn {
            background: var(--yellow-dim);
            border: 1px solid rgba(251,191,36,0.2);
            color: var(--yellow);
        }
        .alert-success {
            background: var(--green-dim);
            border: 1px solid rgba(16,185,129,0.2);
            color: var(--green);
        }

        /* ════════════════════════════════════
           COPY BUTTON
           ════════════════════════════════════ */
        .copy-btn {
            cursor: pointer;
            font-size: 0.72rem;
            font-family: var(--mono);
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border);
            padding: 2px 10px;
            border-radius: 6px;
            transition: all 0.18s;
        }
        .copy-btn:hover {
            background: rgba(124,58,237,0.12);
            border-color: rgba(124,58,237,0.3);
            color: var(--accent2);
        }

        /* ════════════════════════════════════
           SPINNER
           ════════════════════════════════════ */
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner {
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,0.1);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        /* ════════════════════════════════════
           FINANCIAL SUMMARY CARD
           ════════════════════════════════════ */
        .fin-card {
            background: linear-gradient(135deg, rgba(124,58,237,0.12), rgba(79,70,229,0.07));
            border: 1px solid rgba(124,58,237,0.2);
            border-radius: var(--radius);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1rem;
        }
        .fin-card .fin-label {
            font-size: 0.7rem;
            font-weight: 800;
            color: rgba(167,139,250,0.7);
            text-transform: uppercase;
            letter-spacing: 0.12em;
            margin-bottom: 6px;
        }
        .fin-card .fin-amount {
            font-size: 1.75rem;
            font-weight: 900;
            color: white;
            font-family: var(--mono);
            letter-spacing: -0.02em;
        }

        /* ════════════════════════════════════
           RECEIPT STYLE DIVIDER
           ════════════════════════════════════ */
        .dashed-divider {
            border: none;
            border-top: 2px dashed rgba(255,255,255,0.08);
            margin: 1.25rem 0;
        }

        /* ════════════════════════════════════
           SCROLLBAR
           ════════════════════════════════════ */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 99px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.15); }

        /* ════════════════════════════════════
           FADE IN ANIMATION
           ════════════════════════════════════ */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .main > * {
            animation: fadeInUp 0.4s ease forwards;
        }
    </style>
</head>
<body>

{{-- ══════════════════════════════════
     NAVBAR
     ══════════════════════════════════ --}}
<nav class="nav">
    <a href="/" class="nav-brand">
        <div class="nav-brand-icon">N</div>
        Nexora POS
        <span class="badge">DEV CONSOLE</span>
    </a>
    <div class="nav-links">
        <a href="/register"      class="{{ request()->is('register','test-register') ? 'active' : '' }}">Register</a>
        <a href="/login"         class="{{ request()->is('login','test-login') ? 'active' : '' }}">Login</a>
        <a href="/tenant"        class="{{ request()->is('tenant','test-tenant') ? 'active' : '' }}">Tenants</a>
        <a href="/add-product"   class="{{ request()->is('add-product','test-add-product') ? 'active' : '' }}">Products</a>
    </div>
</nav>

{{-- ══════════════════════════════════
     STATUS BAR
     ══════════════════════════════════ --}}
<div class="status-bar">
    <div class="status-dot"></div>
    <span>Laravel API Running</span>
    <span class="status-divider">·</span>
    <span class="status-tag">Nexora POS v2.0</span>
    <span class="status-divider">·</span>
    <span>PHP {{ PHP_VERSION }}</span>
    <span class="status-divider">·</span>
    <span>{{ now()->format('d M Y · H:i:s') }} WIB</span>
    <span class="status-divider">·</span>
    <span style="color: #10b981;">MySQL Connected</span>
</div>

{{-- ══════════════════════════════════
     MAIN CONTENT
     ══════════════════════════════════ --}}
<main class="main">
    @yield('content')
</main>

<script>
function copyText(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✓ Copied!';
        btn.style.color = '#10b981';
        btn.style.borderColor = 'rgba(16,185,129,0.3)';
        btn.style.background = 'rgba(16,185,129,0.08)';
        setTimeout(() => {
            btn.textContent = orig;
            btn.style.color = '';
            btn.style.borderColor = '';
            btn.style.background = '';
        }, 2000);
    });
}
</script>

</body>
</html>
