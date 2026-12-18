@props(['title', 'status' => 'Registration is open'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | Midnight Echoes</title>
    <style>
        :root { --ink:#17211b; --muted:#66736b; --paper:#f5f2eb; --card:#fffdf8; --line:#d9ddd5; --green:#1f5b47; --lime:#d8f36b; --orange:#ed724a; }
        * { box-sizing: border-box; }
        body { margin:0; color:var(--ink); background:var(--paper); font-family:Georgia, 'Times New Roman', serif; }
        .page { display:flex; flex-direction:column; min-height:100vh; padding:28px 6vw 40px; background:radial-gradient(circle at 88% 4%, #e4edc8 0, transparent 28%), var(--paper); }
        .topbar, .layout, .footer { width:min(1180px, 100%); margin:0 auto; }
        .topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:66px; font:13px Arial, sans-serif; letter-spacing:.12em; text-transform:uppercase; }
        .brand { font-weight:bold; }
        .status { display:inline-flex; align-items:center; gap:8px; margin-right:8px; border:1px solid #c9d8b4; border-radius:999px; padding:7px 12px; color:var(--green); background:#eef3e0; font-size:11px; letter-spacing:.1em; }
        .status:before { width:7px; height:7px; border-radius:50%; background:var(--green); content:''; }
        .layout { display:grid; grid-template-columns:minmax(260px,.8fr) minmax(420px,1.2fr); gap:clamp(34px,8vw,110px); align-items:start; }
        .intro { padding-top:12px; }
        .eyebrow { display:inline-flex; align-items:center; gap:8px; margin-bottom:22px; color:var(--orange); font:700 12px/1.2 Arial, sans-serif; letter-spacing:.16em; text-transform:uppercase; }
        .eyebrow:before { width:26px; height:2px; background:var(--orange); content:''; }
        h1 { max-width:520px; margin:0 0 22px; font-size:clamp(50px,7vw,92px); line-height:.88; letter-spacing:-.06em; font-weight:500; }
        .lead { max-width:390px; margin:0 0 38px; color:var(--muted); font:16px/1.65 Arial, sans-serif; }
        .event-meta { display:grid; gap:14px; max-width:390px; border-top:1px solid var(--line); padding-top:20px; font:13px/1.5 Arial, sans-serif; }
        .event-meta div { display:flex; justify-content:space-between; gap:20px; } .event-meta span:first-child { color:var(--muted); } .event-meta span:last-child { text-align:right; font-weight:bold; }
        .form-card { padding:clamp(24px,4vw,46px); background:var(--card); border:1px solid var(--line); box-shadow:18px 18px 0 var(--lime); }
        .form-heading { display:flex; justify-content:space-between; align-items:baseline; gap:20px; margin-bottom:30px; border-bottom:1px solid var(--line); padding-bottom:18px; }
        h2 { margin:0; font-size:27px; font-weight:500; } .step { color:var(--muted); font:12px Arial, sans-serif; letter-spacing:.08em; }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px 16px; } .field { display:grid; align-content:start; gap:8px; } .field.full { grid-column:1 / -1; }
        label { font:700 12px Arial, sans-serif; letter-spacing:.04em; }
        input, select { width:100%; min-height:48px; border:1px solid var(--line); border-radius:0; padding:0 13px; color:var(--ink); background:#fff; font:15px Arial, sans-serif; }
        select { height:48px; padding-right:40px; cursor:pointer; -webkit-appearance:none; appearance:none; background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1.5l5 5 5-5' fill='none' stroke='%2317211b' stroke-width='1.6'/%3E%3C/svg%3E") no-repeat right 15px center; }
        input:focus, select:focus { outline:2px solid var(--green); outline-offset:2px; }
        .summary { display:flex; justify-content:space-between; align-items:center; margin-top:30px; border-top:1px solid var(--line); padding-top:22px; font:13px Arial, sans-serif; }
        .summary span { color:var(--muted); } .summary strong { color:var(--green); font-size:24px; }
        .terms { display:flex; align-items:flex-start; gap:10px; margin:22px 0; color:var(--muted); font:12px/1.5 Arial, sans-serif; }
        .terms input { width:16px; min-height:16px; margin-top:1px; accent-color:var(--green); }
        button { width:100%; min-height:54px; border:0; cursor:pointer; color:#fff; background:var(--green); font:700 13px Arial, sans-serif; letter-spacing:.1em; text-transform:uppercase; transition:background .2s, transform .2s; }
        button:hover:not(:disabled) { background:#153f32; transform:translateY(-2px); }
        button:disabled { cursor:not-allowed; color:#8a938d; background:#d9ddd5; }
        .error { color:var(--orange); font:12px Arial, sans-serif; }
        .errors { margin-bottom:22px; border-left:3px solid var(--orange); padding:12px 14px; color:var(--orange); background:#fbeee7; font:13px/1.5 Arial, sans-serif; }
        .footer { margin-top:auto; padding-top:72px; color:var(--muted); font:11px Arial, sans-serif; letter-spacing:.08em; text-transform:uppercase; }
        a.brand { color:inherit; text-decoration:none; }
        .button { display:flex; align-items:center; justify-content:center; width:100%; min-height:54px; color:#fff; background:var(--green); font:700 13px Arial, sans-serif; letter-spacing:.1em; text-transform:uppercase; text-decoration:none; transition:background .2s, transform .2s; }
        .button:hover { background:#153f32; transform:translateY(-2px); }
        .button.secondary { color:var(--green); background:transparent; border:1px solid var(--green); }
        .button.secondary:hover { background:#eef3e6; }
        .notice { margin:22px 0; border-left:3px solid var(--orange); padding:12px 14px; color:var(--green); background:#f8f2df; font:13px/1.6 Arial, sans-serif; }
        .badge { display:inline-block; padding:5px 9px; font:700 11px Arial, sans-serif; letter-spacing:.1em; text-transform:uppercase; }
        .badge.pending { color:#b4522f; background:#fbeee7; } .badge.paid { color:var(--green); background:#e6f2c4; }
        .order-lines { display:grid; gap:14px; font:14px/1.5 Arial, sans-serif; }
        .order-lines div { display:flex; justify-content:space-between; align-items:center; gap:20px; } .order-lines span:first-child { color:var(--muted); } .order-lines span:last-child { text-align:right; font-weight:bold; }
        .method-switch { margin-top:30px; }
        .method-switch p { margin:0 0 10px; font:700 12px Arial, sans-serif; letter-spacing:.04em; }
        .method-options { display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; }
        .method-options button { min-height:44px; padding:0 8px; border:1px solid var(--line); color:var(--ink); background:#fff; font:700 12px Arial, sans-serif; letter-spacing:.04em; text-transform:none; }
        .method-options button:hover:not(:disabled) { border-color:var(--green); background:#f3f6ee; transform:none; }
        .method-options button[aria-pressed="true"], .method-options button[aria-pressed="true"]:disabled { cursor:default; border-color:var(--green); color:#fff; background:var(--green); }
        .pay-box { margin-top:16px; border:1px dashed #b9c0b6; padding:26px 22px; text-align:center; background:#fff; }
        .pay-label { margin:0 0 14px; color:var(--muted); font:700 11px Arial, sans-serif; letter-spacing:.14em; text-transform:uppercase; }
        .pay-code { margin:0; color:var(--ink); font:600 clamp(20px,3vw,26px) 'Courier New', monospace; letter-spacing:.06em; }
        .pay-help { margin:14px 0 0; color:var(--muted); font:13px/1.6 Arial, sans-serif; }
        .qr { display:block; width:176px; height:176px; margin:0 auto; }
        .stock { max-width:390px; margin-top:34px; border-top:1px solid var(--line); padding-top:20px; font:13px/1.5 Arial, sans-serif; }
        .stock-heading { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; font-weight:bold; }
        .live { display:inline-flex; align-items:center; gap:6px; color:var(--muted); font-size:11px; letter-spacing:.12em; text-transform:uppercase; }
        .live:before { width:8px; height:8px; border-radius:50%; background:#b9c0b6; content:''; }
        .live.on { color:var(--green); } .live.on:before { background:var(--orange); animation:pulse 1.4s infinite; }
        .stock-row { margin-bottom:12px; } .stock-line { display:flex; justify-content:space-between; } .stock-line span:first-child { color:var(--muted); }
        .stock-bar { height:6px; margin-top:6px; background:var(--line); } .stock-bar span { display:block; width:100%; height:100%; background:var(--green); transition:width .6s ease; }
        .stock-row.sold-out .stock-line strong { color:var(--orange); }
        .stock-row.flash .stock-bar span { animation:flash 1.2s; }
        .feed-title { margin:20px 0 8px; font-weight:bold; }
        .feed { margin:0; padding:0; list-style:none; color:var(--muted); } .feed li { padding:6px 0; border-bottom:1px dashed var(--line); } .feed li:first-child:not(.feed-empty) { color:var(--ink); }
        .stock.wide { max-width:none; margin-top:0; border-top:0; padding-top:0; }
        .event-log { max-height:220px; overflow:auto; margin:0; padding:10px 12px; list-style:none; color:#d8f36b; background:var(--ink); font:12px/1.6 'Courier New', monospace; }
        .event-log li { word-break:break-all; }
        .live-link { display:inline-block; margin-top:14px; color:var(--green); font:700 12px Arial, sans-serif; letter-spacing:.04em; }
        .toast { position:fixed; right:24px; bottom:24px; z-index:10; max-width:320px; padding:14px 18px; color:#fff; background:var(--green); box-shadow:6px 6px 0 var(--lime); font:700 13px/1.4 Arial, sans-serif; animation:toast-in .3s ease; }
        .toast[hidden] { display:none; }
        @keyframes toast-in { from { opacity:0; transform:translateY(12px); } }
        @keyframes pulse { 50% { opacity:.3; } }
        @keyframes flash { 0%, 60% { background:var(--orange); } }
        @media (prefers-reduced-motion: reduce) { .live.on:before, .stock-row.flash .stock-bar span, .toast { animation:none; transition:none; } .stock-bar span { transition:none; } }
        .nav { display:flex; align-items:center; gap:22px; }
        .nav a { color:var(--ink); text-decoration:none; } .nav a:hover, .nav a.active { color:var(--green); text-decoration:underline; text-underline-offset:5px; }
        .nav form { margin:0; }
        .nav-user { display:inline-flex; align-items:center; gap:9px; color:var(--ink); font-weight:bold; letter-spacing:.06em; white-space:nowrap; text-transform:none; }
        .nav-avatar { display:inline-grid; place-items:center; width:30px; height:30px; border-radius:50%; color:var(--ink); background:var(--lime); font-size:13px; }
        .nav-logout { display:inline-flex; align-items:center; gap:7px; width:auto; min-height:0; border:1px solid var(--ink); padding:8px 14px; color:var(--ink); background:transparent; font:bold 12px Arial, sans-serif; letter-spacing:.1em; text-transform:uppercase; }
        .nav-logout:hover:not(:disabled) { border-color:var(--orange); color:#fff; background:var(--orange); transform:none; }
        .nav .nav-cta { padding:10px 18px; border:1px solid var(--green); color:#fff; background:var(--green); font-weight:bold; } .nav .nav-cta:hover, .nav .nav-cta.active { border-color:var(--lime); background:var(--lime); color:var(--ink); text-decoration:none; }
        .flash-message { position:fixed; top:92px; left:50%; z-index:30; display:flex; align-items:flex-start; gap:14px; width:min(560px, calc(100% - 32px)); border-left:3px solid var(--green); padding:14px 14px 14px 18px; color:var(--green); background:#e6f2c4; box-shadow:0 12px 30px rgba(23,33,27,.16); font:14px/1.5 Arial, sans-serif; opacity:0; transform:translate(-50%, calc(-100% - 120px)) scale(.96); }
        /* Notification-centre style: drops in from the top with a small spring, slides back up when it leaves. */
        .flash-message.is-visible { opacity:1; transform:translate(-50%, 0) scale(1); transition:transform .65s cubic-bezier(.3, 1.35, .45, 1), opacity .25s ease-out; }
        .flash-message.is-hiding { opacity:0; transform:translate(-50%, calc(-100% - 120px)) scale(.96); transition:transform .4s cubic-bezier(.4, 0, 1, 1), opacity .25s ease-in .15s; }
        @media (prefers-reduced-motion: reduce) { .flash-message.is-visible, .flash-message.is-hiding { transition:none; } }
        .flash-message p { display:-webkit-box; flex:1; margin:0; overflow:hidden; -webkit-box-orient:vertical; -webkit-line-clamp:2; } /* a notification never grows past two lines */
        .flash-close { flex:none; width:28px; min-height:28px; margin:-3px -3px 0 0; padding:0; color:var(--green); background:none; font:20px/1 Arial, sans-serif; }
        .flash-close:hover:not(:disabled) { color:var(--ink); background:rgba(31,91,71,.12); transform:none; }
        .confirm-dialog { width:min(420px, calc(100% - 32px)); border:1px solid var(--line); padding:32px; color:var(--ink); background:var(--card); box-shadow:14px 14px 0 var(--lime); }
        html { scrollbar-gutter:stable; }
        html:has(dialog[open]) { overflow:hidden; } /* any open pop-up freezes the page behind it */
        .confirm-dialog::backdrop { background:rgba(23,33,27,.45); }
        .confirm-dialog h2 { margin-bottom:10px; }
        .confirm-dialog p { margin:0 0 26px; color:var(--muted); font:15px/1.6 Arial, sans-serif; }
        .confirm-actions { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .confirm-actions .danger { background:var(--orange); } .confirm-actions .danger:hover:not(:disabled) { background:#cf5631; }
        .auth-layout { width:min(480px, 100%); margin:0 auto; }
        .auth-layout .form-heading { margin-bottom:10px; }
        .password-rules { display:flex; flex-wrap:wrap; gap:4px 16px; margin:0; padding:0; color:var(--muted); font:12px/1.5 Arial, sans-serif; list-style:none; }
        .password-rules li:before { display:inline-block; width:14px; content:'○'; }
        .password-rules li.met { color:var(--green); } .password-rules li.met:before { content:'✓'; font-weight:bold; }
        .field-hint.ok { color:var(--green); } .field-hint.bad { color:var(--orange); }
        input[aria-invalid="true"] { border-color:var(--orange); }
        .notice.is-error { border-color:var(--orange); color:var(--orange); background:#fbeee7; }
        .auth-switch { margin:22px 0 0; color:var(--muted); font:13px Arial, sans-serif; text-align:center; } .auth-switch a { color:var(--green); font-weight:bold; }
        .field-hint { color:var(--muted); font:12px/1.5 Arial, sans-serif; }
        input[readonly] { color:var(--muted); background:#f3f1ea; }
        .button-row { display:grid; gap:10px; margin-top:26px; }
        .card-lead { margin:0 0 26px; color:var(--muted); font:15px/1.65 Arial, sans-serif; }
        .ticket-list { display:grid; gap:14px; margin:0; padding:0; list-style:none; }
        .ticket-item { display:grid; gap:10px; border:1px solid var(--line); padding:18px 20px; color:inherit; background:#fff; text-decoration:none; font:14px/1.5 Arial, sans-serif; transition:border-color .2s, transform .2s; }
        .ticket-item:hover { border-color:var(--green); transform:translateY(-2px); }
        .ticket-item-top, .ticket-item-bottom { display:flex; justify-content:space-between; align-items:center; gap:16px; }
        .ticket-code { font:600 16px 'Courier New', monospace; letter-spacing:.04em; }
        .ticket-item-bottom { color:var(--muted); font-size:13px; } .ticket-item-bottom strong { color:var(--green); }
        @media (max-width: 860px) {
            .layout { grid-template-columns:1fr; }
            .flash-message { top:12px; }
            .topbar { flex-wrap:wrap; gap:14px; margin-bottom:40px; } .nav { flex-wrap:wrap; gap:14px; } .nav .status { display:none; }
        }
        .simulation { margin:16px 0 22px; color:var(--muted); font:12px/1.5 Arial, sans-serif; text-align:center; }
    </style>
</head>
<body>
    <div class="page">
        <header class="topbar">
            <a class="brand" href="{{ route('home') }}">ME / 26</a>
            <nav class="nav" aria-label="Navigasi akun">
                @auth
                    <a href="{{ route('my-tickets') }}" @class(['active' => request()->routeIs('my-tickets')])>Tiket saya</a>
                    <span class="nav-user" title="{{ auth()->user()->name }} · {{ auth()->user()->email }}">
                        <span class="nav-avatar" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        {{ auth()->user()->short_name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}" id="logout-form">
                        @csrf
                        <button type="submit" class="nav-logout">
                            <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Keluar
                        </button>
                    </form>
                @else
                    @if ($status)
                        <span class="status">{{ $status }}</span>
                    @endif
                    <a href="{{ route('login') }}" @class(['active' => request()->routeIs('login')])>Masuk</a>
                    <a @class(['nav-cta', 'active' => request()->routeIs('register')]) href="{{ route('register') }}">Daftar</a>
                @endauth
            </nav>
        </header>
        @if (session('status'))
            <div class="flash-message" id="flash-message" role="status">
                <p title="{{ session('status') }}">{{ session('status') }}</p>
                <button type="button" class="flash-close" aria-label="Tutup pemberitahuan">&times;</button>
            </div>
        @endif
        {{ $slot }}
        <footer class="footer">Midnight Echoes / Make the night count</footer>
    </div>
    @auth
        <dialog class="confirm-dialog" id="logout-dialog" aria-labelledby="logout-title">
            <h2 id="logout-title">Keluar dari akun?</h2>
            <p>Kamu perlu masuk lagi untuk membeli tiket atau melihat Tiket saya.</p>
            <div class="confirm-actions">
                <button type="button" class="button secondary" data-cancel autofocus>Batal</button>
                <button type="button" class="danger" data-confirm>Ya, keluar</button>
            </div>
        </dialog>
    @endauth
    <script>
        const logoutForm = document.getElementById('logout-form');
        const logoutDialog = document.getElementById('logout-dialog');
        if (logoutForm && logoutDialog?.showModal) {
            logoutForm.addEventListener('submit', (event) => { event.preventDefault(); logoutDialog.showModal(); });
            logoutDialog.querySelector('[data-cancel]').addEventListener('click', () => logoutDialog.close());
            logoutDialog.querySelector('[data-confirm]').addEventListener('click', () => logoutForm.submit());
        }

        const flashMessage = document.getElementById('flash-message');
        if (flashMessage) {
            const hideFlashMessage = () => {
                flashMessage.classList.replace('is-visible', 'is-hiding');
                setTimeout(() => flashMessage.remove(), 450);
            };
            requestAnimationFrame(() => requestAnimationFrame(() => flashMessage.classList.add('is-visible')));
            const autoHide = setTimeout(hideFlashMessage, 6000);
            flashMessage.querySelector('.flash-close').addEventListener('click', () => { clearTimeout(autoHide); hideFlashMessage(); });
        }
    </script>
    {{ $scripts ?? '' }}
</body>
</html>
