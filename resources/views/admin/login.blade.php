<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Đăng nhập · CDN Admin</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f5f6f8;
               font: 14px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; color: #1f2933; }
        .box { width: 100%; max-width: 360px; background: #fff; border: 1px solid #e3e6ea; border-radius: 10px; padding: 28px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        p { color: #6b7785; margin: 0 0 20px; }
        label { display: block; font-weight: 600; margin: 12px 0 4px; }
        input[type=email], input[type=password] { width: 100%; border: 1px solid #d5dae0; border-radius: 6px; padding: 9px 11px; font: inherit; }
        input:focus { outline: 2px solid #bfd3ff; border-color: #2563eb; }
        .remember { display: flex; align-items: center; gap: 6px; margin: 14px 0 18px; font-weight: 400; }
        button { width: 100%; background: #2563eb; color: #fff; border: 0; border-radius: 6px; padding: 10px; font: inherit; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .error { background: #fdecec; color: #dc2626; padding: 9px 12px; border-radius: 6px; margin-bottom: 8px; }
    </style>
</head>
<body>
<form class="box" method="POST" action="{{ route('admin.login') }}">
    @csrf
    <h1>CDN Admin</h1>
    <p>Đăng nhập để quản lý file và xem log.</p>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

    <label for="password">Mật khẩu</label>
    <input id="password" type="password" name="password" required autocomplete="current-password">

    <label class="remember"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label>

    <button type="submit">Đăng nhập</button>
</form>
</body>
</html>
