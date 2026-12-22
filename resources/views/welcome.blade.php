<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>{{ config('settings.brand_name') }} — {{ config('settings.brand_company') }} | {{ config('settings.brand_subtitle') }}</title>
    <meta name="description" content="Velantrio Ventures IT, AI & Offshore Operations CRM — managing AI solutions, custom software & CRM delivery, cloud consulting, dedicated offshore teams, and BPO/KPO operations." />
    <link rel="preconnect" href="https://rsms.me">
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css" />
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #060b16;
            color: #e2e8f0;
            min-height: 100vh;
            overflow-x: hidden;
            line-height: 1.55;
        }
        .vt-bg {
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 65% 55% at 15% 15%, rgba(79, 70, 229, 0.28), transparent 60%),
                radial-gradient(ellipse 55% 45% at 88% 20%, rgba(6, 182, 212, 0.22), transparent 55%),
                radial-gradient(ellipse 50% 45% at 50% 95%, rgba(37, 99, 235, 0.18), transparent 60%),
                linear-gradient(180deg, #060b16 0%, #0b1120 100%);
            z-index: -2;
        }
        .vt-grid {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.055) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.055) 1px, transparent 1px);
            background-size: 44px 44px;
            mask-image: radial-gradient(ellipse 80% 75% at 50% 35%, #000 35%, transparent 100%);
            z-index: -1;
        }
        .container { max-width: 1160px; margin: 0 auto; padding: 0 24px; }
        nav.top-nav {
            display: flex; align-items: center; justify-content: space-between;
            padding: 22px 0; border-bottom: 1px solid rgba(148, 163, 184, 0.12);
        }
        .brand { display: inline-flex; align-items: center; gap: 11px; text-decoration: none; color: #fff; }
        .brand-text strong { font-size: 1.2rem; font-weight: 700; letter-spacing: -0.025em; }
        .brand-text strong span { color: #06b6d4; }
        .brand-text small { display: block; font-size: 0.66rem; letter-spacing: 0.08em; text-transform: uppercase; color: #94a3b8; margin-top: 1px; }
        .nav-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 18px; border-radius: 10px; font-size: 0.88rem; font-weight: 600;
            text-decoration: none; transition: all 0.18s ease; border: 1px solid transparent;
        }
        .btn-ghost { color: #cbd5e1; background: rgba(255, 255, 255, 0.05); border-color: rgba(148, 163, 184, 0.2); }
        .btn-ghost:hover { background: rgba(255, 255, 255, 0.11); color: #fff; }
        .btn-primary {
            color: #fff; background: linear-gradient(135deg, #4f46e5 0%, #2563eb 55%, #06b6d4 100%);
            box-shadow: 0 8px 26px rgba(79, 70, 229, 0.35);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 12px 32px rgba(79, 70, 229, 0.45); }
        .hero { padding: 72px 0 48px; text-align: center; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 14px; border-radius: 999px;
            background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.3);
            color: #67e8f9; font-size: 0.78rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase;
            margin-bottom: 22px;
        }
        h1 { font-size: clamp(2.25rem, 5vw, 3.85rem); font-weight: 800; line-height: 1.08; letter-spacing: -0.035em; color: #f8fafc; max-width: 820px; margin: 0 auto 20px; }
        h1 .grad { background: linear-gradient(135deg, #818cf8 0%, #38bdf8 55%, #22d3ee 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .lead { font-size: 1.08rem; color: #94a3b8; max-width: 650px; margin: 0 auto 34px; }
        .hero-cta { display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; }
        .hero-cta .btn { padding: 13px 26px; font-size: 0.95rem; }
        .metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin: 52px auto 0; max-width: 880px; }
        .metric { background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 14px; padding: 18px 20px; text-align: center; backdrop-filter: blur(10px); }
        .metric strong { display: block; font-size: 1.55rem; font-weight: 700; color: #f8fafc; letter-spacing: -0.02em; }
        .metric span { font-size: 0.78rem; color: #94a3b8; }
        .section-title { text-align: center; margin: 68px 0 28px; }
        .section-title h2 { font-size: 1.6rem; font-weight: 700; color: #f8fafc; letter-spacing: -0.02em; }
        .section-title p { color: #94a3b8; font-size: 0.95rem; margin-top: 6px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px; }
        .card { background: rgba(15, 23, 42, 0.62); border: 1px solid rgba(148, 163, 184, 0.14); border-radius: 16px; padding: 24px; backdrop-filter: blur(12px); transition: transform 0.18s ease, border-color 0.18s ease, background 0.18s ease; }
        .card:hover { transform: translateY(-3px); border-color: rgba(99, 102, 241, 0.45); background: rgba(15, 23, 42, 0.85); }
        .icon-box { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.35rem; margin-bottom: 14px; background: linear-gradient(135deg, rgba(79, 70, 229, 0.28), rgba(6, 182, 212, 0.18)); border: 1px solid rgba(129, 140, 248, 0.3); color: #67e8f9; }
        .card h3 { font-size: 1.05rem; font-weight: 600; color: #f8fafc; margin-bottom: 8px; }
        .card p { font-size: 0.88rem; color: #94a3b8; }
        footer { margin-top: 72px; padding: 28px 0; border-top: 1px solid rgba(148, 163, 184, 0.12); display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; font-size: 0.82rem; color: #64748b; }
        footer a { color: #94a3b8; text-decoration: none; }
        footer a:hover { color: #67e8f9; }
    </style>
</head>
<body>
    <div class="vt-bg"></div>
    <div class="vt-grid"></div>
    <div class="container">
        <nav class="top-nav">
            <a href="{{ url('/') }}" class="brand">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="vtHeroHex" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#4f46e5" />
                            <stop offset="55%" stop-color="#2563eb" />
                            <stop offset="100%" stop-color="#06b6d4" />
                        </linearGradient>
                    </defs>
                    <path d="M20 2L35.588 11V29L20 38L4.412 29V11L20 2Z" fill="url(#vtHeroHex)" />
                    <path d="M12.5 14L20 27.5L27.5 14H24L20 21.4L16 14H12.5Z" fill="#ffffff" />
                    <circle cx="20" cy="11.5" r="2" fill="#67e8f9" />
                </svg>
                <span class="brand-text">
                    <strong>Velantrio<span>.</span></strong>
                    <small>IT &amp; AI CRM Platform</small>
                </span>
            </a>
            <div class="nav-actions">
                <a href="{{ config('settings.brand_url') }}" target="_blank" rel="noopener" class="btn btn-ghost"><i class="ti ti-world"></i> velantrio.com</a>
                @if (Route::has('customer.login'))
                    <a href="{{ route('customer.login') }}" class="btn btn-ghost"><i class="ti ti-user-check"></i> Client Portal</a>
                @endif
                @if (Route::has('admin.auth.login'))
                    <a href="{{ route('admin.auth.login') }}" class="btn btn-primary"><i class="ti ti-lock"></i> Team CRM Login</a>
                @endif
            </div>
        </nav>

        <section class="hero">
            <div class="eyebrow"><i class="ti ti-sparkles"></i> {{ config('settings.brand_company') }} &bull; {{ config('settings.brand_tagline') }}</div>
            <h1>Intelligent <span class="grad">IT, AI &amp; Offshore Operations</span> CRM</h1>
            <p class="lead">
                Centralize AI solution pipelines, custom web &amp; CRM delivery, dedicated offshore pods,
                client enquiries, automated chatbot lead capture, and SLA-backed BPO/KPO operations from one unified command center.
            </p>
            <div class="hero-cta">
                @if (Route::has('admin.auth.login'))
                    <a href="{{ route('admin.auth.login') }}" class="btn btn-primary"><i class="ti ti-layout-dashboard"></i> Launch CRM Workspace</a>
                @endif
                @if (Route::has('customer.login'))
                    <a href="{{ route('customer.login') }}" class="btn btn-ghost"><i class="ti ti-shield-check"></i> Client Delivery Portal</a>
                @endif
            </div>
            <div class="metrics">
                <div class="metric"><strong>AI-First</strong><span>Gemini Lead Capture &amp; Routing</span></div>
                <div class="metric"><strong>24/7/365</strong><span>Mohali Global Delivery Hub</span></div>
                <div class="metric"><strong>&lt; 2 hrs</strong><span>Enterprise Response SLA</span></div>
                <div class="metric"><strong>5–14 Days</strong><span>Offshore Team Onboarding</span></div>
            </div>
        </section>

        <div class="section-title">
            <h2>Core Capabilities Managed Inside Velantrio CRM</h2>
            <p>End-to-end delivery pipelines for global technology, automation, and operational teams.</p>
        </div>

        <section class="grid">
            <article class="card"><div class="icon-box"><i class="ti ti-sparkles"></i></div><h3>AI Solutions &amp; Workflow Automation</h3><p>Custom AI chatbots, document intelligence, LLM integrations, and human-in-the-loop automation with RBAC guardrails.</p></article>
            <article class="card"><div class="icon-box"><i class="ti ti-code"></i></div><h3>Web, Software &amp; CRM Engineering</h3><p>Full-stack agile engineering for custom SaaS products, enterprise portals, internal tooling, and tailored CRM ecosystems.</p></article>
            <article class="card"><div class="icon-box"><i class="ti ti-cloud-computing"></i></div><h3>IT Consulting &amp; Cloud Modernization</h3><p>Enterprise architecture, custom API integrations, cloud optimization, and security compliance audits led by senior engineers.</p></article>
            <article class="card"><div class="icon-box"><i class="ti ti-users-group"></i></div><h3>Dedicated Offshore Teams</h3><p>Full-time integrated remote engineering, analyst, and operations pods working directly inside client workflows.</p></article>
            <article class="card"><div class="icon-box"><i class="ti ti-headset"></i></div><h3>BPO &amp; KPO Operations</h3><p>SLA-backed voice, chat, helpdesk, financial research, KYC/AML verification, and e-commerce back-office execution.</p></article>
            <article class="card"><div class="icon-box"><i class="ti ti-database-check"></i></div><h3>Data Management &amp; Validation</h3><p>Tele-data validation, CRM hygiene, deduplication, enrichment, and multi-stage QA audits with daily batch accuracy reporting.</p></article>
        </section>

        <footer>
            <div>&copy; {{ date('Y') }} <strong style="color:#e2e8f0;">{{ config('settings.brand_company') }}</strong> &bull; {{ config('settings.brand_address') }}</div>
            <div style="display:flex; gap:16px;">
                <a href="mailto:{{ config('settings.brand_email') }}">{{ config('settings.brand_email') }}</a>
                <a href="{{ config('settings.brand_url') }}" target="_blank" rel="noopener">{{ config('settings.brand_domain') }}</a>
            </div>
        </footer>
    </div>
</body>
</html>
