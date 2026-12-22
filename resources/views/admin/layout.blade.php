<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · CDN</title>
    <style>
        :root {
            --bg: #f5f6f8; --panel: #fff; --border: #e3e6ea; --text: #1f2933; --muted: #6b7785;
            --primary: #2563eb; --primary-soft: #e8efff; --danger: #dc2626; --danger-soft: #fdecec;
            --warning: #b45309; --warning-soft: #fdf3e2; --success: #15803d; --success-soft: #e7f6ec;
            --info: #0e7490; --info-soft: #e3f4f8; --sidebar: #111827; --radius: 8px;
            --mono: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; color: var(--text); background: var(--bg); }
        a { color: var(--primary); text-decoration: none; }
        a:hover { text-decoration: underline; }
        code, pre { font-family: var(--mono); font-size: 12.5px; }
        code { background: #f0f2f5; padding: 1px 5px; border-radius: 4px; }

        .app { display: flex; min-height: 100vh; }
        .sidebar { width: 220px; flex-shrink: 0; background: var(--sidebar); color: #cbd2dc; padding: 18px 12px; position: sticky; top: 0; height: 100vh; }
        .brand { color: #fff; font-weight: 700; font-size: 17px; padding: 4px 10px 18px; }
        .brand small { display: block; color: #8b95a3; font-weight: 400; font-size: 12px; }
        .nav a { display: block; color: #cbd2dc; padding: 8px 10px; border-radius: 6px; margin-bottom: 2px; }
        .nav a:hover { background: #1f2937; text-decoration: none; color: #fff; }
        .nav a.active { background: var(--primary); color: #fff; }
        .sidebar form { margin-top: 24px; padding: 0 10px; }
        .sidebar .user { font-size: 12px; color: #8b95a3; margin-bottom: 6px; word-break: break-all; }
        .main { flex: 1; min-width: 0; padding: 24px 28px 48px; }
        h1 { font-size: 22px; margin: 0 0 18px; }
        h2 { font-size: 16px; margin: 0 0 12px; }

        .card { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px; margin-bottom: 18px; }
        .grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 18px; }
        .stat { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); padding: 14px 16px; }
        .stat .label { color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
        .stat .value { font-size: 22px; font-weight: 700; margin-top: 4px; }
        .stat .sub { color: var(--muted); font-size: 12px; }
        .bar { height: 6px; background: #edf0f3; border-radius: 3px; margin-top: 8px; overflow: hidden; }
        .bar span { display: block; height: 100%; background: var(--primary); }

        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { font-size: 12px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .03em; background: #fafbfc; }
        tr:hover td { background: #fafbfd; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .nowrap { white-space: nowrap; }
        .muted { color: var(--muted); }
        .break { word-break: break-all; }

        .btn { display: inline-block; border: 1px solid var(--border); background: #fff; color: var(--text); padding: 6px 12px; border-radius: 6px; font-size: 13px; cursor: pointer; line-height: 1.4; }
        .btn:hover { background: #f3f4f6; text-decoration: none; }
        .btn-primary { background: var(--primary); border-color: var(--primary); color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-danger { color: var(--danger); border-color: #f3c2c2; }
        .btn-sm { padding: 3px 8px; font-size: 12px; }
        input[type=text], input[type=email], input[type=password], input[type=search], select {
            border: 1px solid var(--border); border-radius: 6px; padding: 6px 10px; font: inherit; background: #fff; min-width: 0;
        }
        .toolbar { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 14px; }
        .toolbar .spacer { flex: 1; }

        .badge { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 11.5px; font-weight: 600; background: #eef0f3; color: var(--muted); text-transform: uppercase; }
        .badge-get { background: var(--success-soft); color: var(--success); }
        .badge-post { background: var(--primary-soft); color: var(--primary); }
        .badge-delete, .lv-error, .lv-critical, .lv-alert, .lv-emergency { background: var(--danger-soft); color: var(--danger); }
        .lv-warning { background: var(--warning-soft); color: var(--warning); }
        .lv-info, .lv-notice { background: var(--info-soft); color: var(--info); }
        .lv-debug { background: #eef0f3; color: var(--muted); }

        .alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .alert-error { background: var(--danger-soft); color: var(--danger); }
        .alert-success { background: var(--success-soft); color: var(--success); }
        .alert-warning { background: var(--warning-soft); color: var(--warning); }

        .crumbs { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; font-size: 15px; margin-bottom: 14px; }
        .crumbs span.sep { color: var(--muted); }
        .icon { display: inline-block; width: 18px; text-align: center; margin-right: 6px; }
        .thumb { width: 44px; height: 44px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border); background: #f3f4f6; display: block; }
        .ext { display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 4px; background: #eef0f3; color: var(--muted); font-size: 10.5px; font-weight: 700; text-transform: uppercase; }

        .pagination { display: flex; flex-wrap: wrap; gap: 4px; list-style: none; padding: 0; margin: 14px 0 0; }
        .pagination .page-link { display: block; padding: 4px 10px; border: 1px solid var(--border); border-radius: 6px; background: #fff; color: var(--text); }
        .pagination .active .page-link { background: var(--primary); border-color: var(--primary); color: #fff; }
        .pagination .disabled .page-link { color: #b5bcc6; }
        nav .small.text-muted, nav p.small { color: var(--muted); font-size: 12px; margin: 10px 0 0; }
        nav .d-sm-none { display: none; }

        pre.stack { background: #0f172a; color: #e2e8f0; padding: 12px; border-radius: 6px; overflow: auto; max-height: 420px; margin: 8px 0 0; white-space: pre; }
        details summary { cursor: pointer; color: var(--primary); font-size: 12.5px; }
        .log-msg { font-family: var(--mono); font-size: 12.5px; word-break: break-word; white-space: pre-wrap; }

        .endpoint { border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 12px; background: #fff; }
        .endpoint-head { display: flex; gap: 10px; align-items: center; padding: 10px 14px; border-bottom: 1px solid var(--border); background: #fafbfc; border-radius: var(--radius) var(--radius) 0 0; }
        .endpoint-head code { background: none; font-size: 13.5px; font-weight: 600; }
        .endpoint-body { padding: 12px 14px; }
        pre.example { background: #0f172a; color: #e2e8f0; padding: 10px 12px; border-radius: 6px; overflow-x: auto; margin: 10px 0 0; }

        @media (max-width: 800px) {
            .app { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: static; }
            .main { padding: 16px; }
        }
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">CDN Admin <small>{{ parse_url(config('cdn.url'), PHP_URL_HOST) }}</small></div>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Tổng quan</a>
            <a href="{{ route('admin.files') }}" class="{{ request()->routeIs('admin.files', 'admin.files.search') ? 'active' : '' }}">Thư mục &amp; file</a>
            <a href="{{ route('admin.file-list') }}" class="{{ request()->routeIs('admin.file-list') ? 'active' : '' }}">Danh sách file</a>
            <a href="{{ route('admin.logs') }}" class="{{ request()->routeIs('admin.logs') ? 'active' : '' }}">Log</a>
            <a href="{{ route('admin.api') }}" class="{{ request()->routeIs('admin.api') ? 'active' : '' }}">Tài liệu API</a>
        </nav>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <div class="user">{{ auth()->user()->email }}</div>
            <button class="btn btn-sm" type="submit">Đăng xuất</button>
        </form>
    </aside>

    <main class="main">
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
