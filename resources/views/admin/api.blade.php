@extends('admin.layout')

@section('title', 'Tài liệu API')

@section('content')
    <h1>Tài liệu API</h1>

    <div class="card">
        <h2>Cấu hình hiện tại</h2>
        <table>
            <tbody>
            <tr><td style="width: 220px;" class="muted">Base URL</td><td><code>{{ $base }}/api</code></td></tr>
            <tr><td class="muted">API key</td><td>
                @if ($keyCount)
                    {{ $keyCount }} key đã cấu hình (<code>CDN_API_KEYS</code>)
                @else
                    <span style="color: var(--danger);">Chưa cấu hình <code>CDN_API_KEYS</code>: web chính chưa gọi được API</span>
                @endif
            </td></tr>
            <tr><td class="muted">Token upload trình duyệt</td><td>
                @if ($hasSecret)
                    Đã cấu hình <code>CDN_SIGNING_SECRET</code>
                @else
                    <span style="color: var(--warning);">Chưa cấu hình <code>CDN_SIGNING_SECRET</code>: không dùng được /api/tokens</span>
                @endif
            </td></tr>
            <tr><td class="muted">CORS (domain gọi từ trình duyệt)</td><td>{{ $cors ? implode(', ', $cors) : 'Chưa cấu hình CDN_CORS_ORIGINS' }}</td></tr>
            <tr><td class="muted">Thư mục được phép</td><td>@foreach ($allowedDirs as $d)<code>{{ $d }}</code> @endforeach</td></tr>
            <tr><td class="muted">Dung lượng tối đa 1 file</td><td>{{ number_format($maxSize, 0, ',', '.') }} MB</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Xác thực</h2>
        <ul style="margin: 0; padding-left: 18px;">
            <li><strong>Web chính (server gọi server):</strong> header <code>X-Api-Key: KEY</code> hoặc <code>Authorization: Bearer KEY</code>. Toàn quyền.</li>
            <li><strong>Trình duyệt:</strong> web chính xin token qua <code>POST /api/tokens</code>, trình duyệt gửi <code>Authorization: Bearer TOKEN</code>. Chỉ dùng cho các API upload, chỉ ghi trong thư mục của token.</li>
            <li>Thành công: <code>{"success": true, ...}</code>. Lỗi dữ liệu: HTTP 422 <code>{"message": "...", "errors": {...}}</code>. Sai key: HTTP 401.</li>
            <li>Đường dẫn luôn là đường dẫn tương đối, bắt đầu bằng thư mục được phép, vd <code>images/donhang/123/design/abc.jpg</code>. File được phát tại <code>{{ config('cdn.url') }}/images/donhang/123/design/abc.jpg</code>.</li>
        </ul>
    </div>

    @foreach ($groups as $group)
        <h2 style="margin-top: 26px;">{{ $group['title'] }} <span class="muted" style="font-weight: 400; font-size: 13px;">· {{ $group['auth'] }}</span></h2>

        @foreach ($group['endpoints'] as $ep)
            <div class="endpoint">
                <div class="endpoint-head">
                    <span class="badge badge-{{ strtolower($ep['method']) }}">{{ $ep['method'] }}</span>
                    <code>{{ $ep['uri'] }}</code>
                </div>
                <div class="endpoint-body">
                    <div>{{ $ep['summary'] }}</div>
                    @if (! empty($ep['params']))
                        <table style="margin-top: 10px;">
                            <thead><tr><th style="width: 180px;">Tham số</th><th style="width: 100px;">Kiểu</th><th>Mô tả</th></tr></thead>
                            <tbody>
                            @foreach ($ep['params'] as [$name, $type, $desc])
                                <tr><td><code>{{ $name }}</code></td><td class="muted">{{ $type }}</td><td>{{ $desc }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                    <pre class="example">{{ str_replace('{base}', $base, $ep['example']) }}</pre>
                </div>
            </div>
        @endforeach
    @endforeach

    <div class="card" style="margin-top: 26px;">
        <h2>Route đang đăng ký</h2>
        <p class="muted" style="margin-top: 0;">Lấy trực tiếp từ router, để đối chiếu với tài liệu ở trên.</p>
        <table>
            <thead><tr><th>Method</th><th>URI</th><th>Controller</th><th>Middleware</th></tr></thead>
            <tbody>
            @foreach ($routes as $r)
                <tr>
                    <td class="nowrap">@foreach (explode('|', $r['methods']) as $m)<span class="badge badge-{{ strtolower($m) }}">{{ $m }}</span> @endforeach</td>
                    <td><code>{{ $r['uri'] }}</code></td>
                    <td class="muted">{{ $r['action'] }}</td>
                    <td class="muted">{{ $r['middleware'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
