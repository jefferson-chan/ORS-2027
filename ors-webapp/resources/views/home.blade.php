<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ORS Template 2027</title>
    <style>
        :root {
            --primary: #1a73e8;
            --primary-hover: #1557b0;
            --green: #15803d;
            --green-hover: #166534;
            --bg-overlay: rgba(15, 23, 42, .72);
            --card-bg: rgba(255, 255, 255, .96);
            --text-main: #1e293b;
            --text-muted: #64748b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(var(--bg-overlay), var(--bg-overlay)),
                url('https://images.unsplash.com/photo-1557683316-973673baf926?auto=format&fit=crop&w=1920&q=80') center/cover no-repeat fixed;
        }

        .container {
            width: 100%;
            max-width: 820px;
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 36px 32px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, .25);
            text-align: center;
        }

        .account-bar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            margin: -12px 0 16px;
            color: var(--text-muted);
            font-size: .82rem;
        }

        .portal-header { margin-bottom: 24px; }
        .portal-title { font-size: 1.85rem; font-weight: 800; color: var(--text-main); letter-spacing: -.02em; }
        .portal-subtitle { margin-top: 4px; color: var(--text-muted); font-size: .9rem; }

        .announcement-box {
            margin-bottom: 28px;
            padding: 18px 20px;
            border-left: 5px solid var(--primary);
            border-radius: 8px;
            background: #eff6ff;
            text-align: left;
        }

        .announcement-badge {
            display: inline-block;
            margin-bottom: 8px;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--primary);
            color: white;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .announcement-title { margin-bottom: 6px; color: var(--text-main); font-size: 1.2rem; }
        .announcement-text { color: var(--text-muted); font-size: .95rem; line-height: 1.5; white-space: pre-line; }
        .signatory-notice { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #bfdbfe; }
        .signatory-item { flex: 1; min-width: 220px; padding: 8px 12px; border: 1px solid #dbeafe; border-radius: 6px; background: white; }
        .signatory-label { display: block; margin-bottom: 2px; color: var(--primary); font-size: .75rem; font-weight: 700; text-transform: uppercase; }
        .signatory-value { color: var(--text-main); font-weight: 600; }

        .button-group { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; }
        .nav-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 22px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, .04);
            color: var(--text-main);
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            transition: all .2s ease;
        }

        .btn-logo { display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; margin-bottom: 12px; border-radius: 12px; background: #eff6ff; color: var(--primary); transition: all .2s ease; }
        .btn-logo svg { width: 26px; height: 26px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .nav-btn:hover { transform: translateY(-3px); border-color: var(--primary); background: var(--primary); box-shadow: 0 10px 15px -3px rgba(26, 115, 232, .3); color: white; }
        .nav-btn:hover .btn-logo { background: rgba(255, 255, 255, .2); color: white; }
        .nav-btn span.sub { margin-top: 5px; font-size: .8rem; font-weight: 400; opacity: .8; }

        @media (max-width: 520px) { .container { padding: 28px 20px; } .portal-title { font-size: 1.55rem; } .account-bar { align-items: flex-end; flex-direction: column; } }
    </style>
</head>
<body>
<main class="container">
    <div class="account-bar">
        @auth
            <span>Signed in as {{ auth()->user()->name }}</span>
            @if (auth()->user()->is_admin && auth()->user()->approval_status === 'approved')
                <a href="{{ route('admin.settings.index') }}">Settings</a>
            @endif
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
        @else
            <a href="{{ route('login') }}">Sign in</a>
            <a href="{{ route('register') }}">Request an account</a>
        @endauth
    </div>

    <div class="portal-header">
        <h1 class="portal-title">ORS Template 2027</h1>
        <p class="portal-subtitle">Obligation Request and Status Portal</p>
    </div>

    <section class="announcement-box" role="note">
        <strong>Approved access:</strong> ORS records and exports are available to signed-in users whose accounts have been approved by an administrator.
    </section>

    <section class="announcement-box">
        <span class="announcement-badge">Announcement</span>
        <h2 class="announcement-title">Box B Signatory Reference</h2>
        <p class="announcement-text">
            {{ $announcement->announcement }}
        </p>
        <div class="signatory-notice">
            <div class="signatory-item">
                <span class="signatory-label">Chief of Budget</span>
                <span class="signatory-value">{{ $announcement->budget_chief }}</span>
            </div>
            <div class="signatory-item">
                <span class="signatory-label">Designation</span>
                <span class="signatory-value">{{ $announcement->designation }}</span>
            </div>
            <div class="signatory-item">
                <span class="signatory-label">Effectivity date</span>
                <span class="signatory-value">{{ $announcement->effectivity_date?->format('F j, Y') ?? 'Not set' }}</span>
            </div>
        </div>
    </section>

    <nav class="button-group" aria-label="Portal navigation">
        <a href="{{ route('ors.index') }}" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><path d="M4 3h16v18H4z"></path><path d="M8 7h8M8 11h8M8 15h5"></path></svg>
            </div>
            Create ORS
            <span class="sub">View All Your Transactions</span>
        </a>
        <a href="{{ route('ors.gass') }}" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line><line x1="6" y1="15" x2="10" y2="15"></line></svg>
            </div>
            School Vouchers
            <span class="sub">Bulk Upload & Generate QR Codes</span>
        </a>
        <a href="{{ route('dashboard') }}" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
            </div>
            Check ORS Status
            <span class="sub">View your encoded records and track your transactions</span>
        </a>
        <a href="{{ route('reports.index') }}" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><path d="M4 20V4h16v16zM8 16v-4M12 16V8M16 16v-6"></path></svg>
            </div>
            Reports
            <span class="sub">Filter, visualize, print and export</span>
        </a>
    </nav>

</main>
</body>
</html>
