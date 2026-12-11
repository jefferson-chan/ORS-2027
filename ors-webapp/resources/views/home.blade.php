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
        .announcement-text { color: var(--text-muted); font-size: .95rem; line-height: 1.5; }
        .signatory-notice { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #bfdbfe; }
        .signatory-item { flex: 1; min-width: 220px; padding: 8px 12px; border: 1px solid #dbeafe; border-radius: 6px; background: white; }
        .signatory-label { display: block; margin-bottom: 2px; color: var(--primary); font-size: .75rem; font-weight: 700; text-transform: uppercase; }
        .signatory-value { color: var(--text-main); font-weight: 600; }

        .button-group { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; }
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

        .export-section { margin-top: 28px; padding-top: 24px; border-top: 1px solid #e2e8f0; text-align: left; }
        .export-header { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
        .export-header svg { width: 22px; height: 22px; fill: none; stroke: var(--green); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .export-header h2 { color: var(--text-main); font-size: 1.05rem; }
        .export-controls { display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end; }
        .control-group { display: flex; flex-direction: column; gap: 6px; }
        .control-group label { color: var(--text-main); font-size: .82rem; font-weight: 600; }
        .control-select { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; outline: none; background: #f8fafc; color: var(--text-main); font-size: .9rem; }
        .control-select:focus { border-color: var(--green); background: white; }
        .btn-export { height: 41px; padding: 10px 18px; border: 0; border-radius: 8px; background: var(--green); color: white; font-size: .9rem; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background-color .2s ease, transform .15s ease; }
        .btn-export:hover { transform: translateY(-1px); background: var(--green-hover); }

        @media (max-width: 680px) { .export-controls { grid-template-columns: 1fr; } }
        @media (max-width: 520px) { .container { padding: 28px 20px; } .portal-title { font-size: 1.55rem; } .account-bar { align-items: flex-end; flex-direction: column; } }
    </style>
</head>
<body>
<main class="container">
    <div class="account-bar">
        @auth
            <span>Signed in as {{ auth()->user()->name }}</span>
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
            Please ensure the following Budget Division signatory details are accurately indicated in Section B of your ORS forms:
        </p>
        <div class="signatory-notice">
            <div class="signatory-item">
                <span class="signatory-label">Chief of Budget</span>
                <span class="signatory-value">[BUDGET CHIEF NAME]</span>
            </div>
            <div class="signatory-item">
                <span class="signatory-label">Designation</span>
                <span class="signatory-value">Chief Administrative Officer</span>
            </div>
        </div>
    </section>

    <nav class="button-group" aria-label="Portal navigation">
        <a href="{{ route('ors.index') }}" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><path d="M4 3h16v18H4z"></path><path d="M8 7h8M8 11h8M8 15h5"></path></svg>
            </div>
            Open ORS Records
            <span class="sub">Create and view database records</span>
        </a>
        <a href="https://script.google.com/a/macros/deped.gov.ph/s/AKfycbyfwrAqkdmlhB5jSgZtJXS3Op1PL9Xl3GDydbDFm1MdVRIGTyNjNeldEsfvr-UqMEvg/exec" target="_blank" rel="noopener noreferrer" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line><line x1="6" y1="15" x2="10" y2="15"></line></svg>
            </div>
            Click here for GMS fund
            <span class="sub">Go to Form / Sheet</span>
        </a>
        <a href="https://example.com/link2" target="_blank" rel="noopener noreferrer" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
            </div>
            Click here for Support to Operations
            <span class="sub">View Dashboard</span>
        </a>
        <a href="https://example.com/link3" target="_blank" rel="noopener noreferrer" class="nav-btn">
            <div class="btn-logo">
                <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
            </div>
            Click here for School Subsidies
            <span class="sub">Open Resources</span>
        </a>
    </nav>

    @auth
    <section class="export-section">
        <div class="export-header">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
            <h2>Export ORS Report (CSV for Excel)</h2>
        </div>

        <form class="export-controls" method="get" action="{{ route('ors.export') }}">
            <div class="control-group">
                <label for="exportOffice">Office / RC</label>
                <select id="exportOffice" name="office" class="control-select">
                    <option value="">-- All Offices --</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office }}">{{ $office }}</option>
                    @endforeach
                    @foreach ($rcCodes as $rcCode)
                        <option value="{{ $rcCode }}">{{ $rcCode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="control-group">
                <label for="exportPap">MFO / PAP / Object Code</label>
                <select id="exportPap" name="pap" class="control-select">
                    <option value="">-- All PAP / Object Codes --</option>
                    @foreach ($papCodes as $papCode)
                        <option value="{{ $papCode }}">{{ $papCode }}</option>
                    @endforeach
                    @foreach ($objectCodes as $objectCode)
                        <option value="{{ $objectCode }}">{{ $objectCode }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-export">Export Filtered CSV</button>
        </form>
    </section>
    @else
        <p>Sign in with an approved account to export ORS reports.</p>
    @endauth
</main>
</body>
</html>
