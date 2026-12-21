@extends('admin.layout')
@php use App\Support\Format; @endphp

@section('title', 'Tổng quan')

@section('content')
    <h1>Tổng quan</h1>

    <div class="grid">
        <div class="stat">
            <div class="label">Ổ đĩa đã dùng</div>
            @if ($diskTotal)
                @php $used = $diskTotal - $diskFree; $pct = round($used / $diskTotal * 100); @endphp
                <div class="value">{{ $pct }}%</div>
                <div class="sub">{{ Format::bytes($used) }} / {{ Format::bytes($diskTotal) }} · còn trống {{ Format::bytes($diskFree) }}</div>
                <div class="bar"><span style="width: {{ $pct }}%; {{ $pct >= 90 ? 'background: var(--danger);' : '' }}"></span></div>
            @else
                <div class="value">—</div>
                <div class="sub">Không đọc được dung lượng ổ đĩa</div>
            @endif
        </div>
        <div class="stat">
            <div class="label">File đã ghi nhận</div>
            <div class="value">{{ $stats ? number_format($stats['count'], 0, ',', '.') : '—' }}</div>
            <div class="sub">Tổng {{ $stats ? Format::bytes($stats['size']) : '—' }} (bảng cdn_files)</div>
            @if ($stats && $stats['deleted'] > 0)
                <div class="sub">Web chính đã xoá: {{ number_format($stats['deleted'], 0, ',', '.') }} file · {{ Format::bytes($stats['deleted_size']) }}</div>
            @endif
        </div>
        <div class="stat">
            <div class="label">Upload hôm nay</div>
            <div class="value">{{ $stats ? number_format($stats['today'], 0, ',', '.') : '—' }}</div>
            <div class="sub">File mới hoặc ghi đè</div>
        </div>
        <div class="stat">
            <div class="label">PHP {{ $php['version'] }}</div>
            <div class="value" style="font-size: 16px;">upload {{ $php['upload_max_filesize'] }} · post {{ $php['post_max_size'] }}</div>
            <div class="sub">memory {{ $php['memory_limit'] }} · timeout {{ $php['max_execution_time'] }}s · zip {{ $php['zip'] ? 'có' : 'KHÔNG' }}</div>
        </div>
    </div>

    @if ($dbError)
        <div class="alert alert-warning">Không đọc được database: {{ \Illuminate\Support\Str::limit($dbError, 200) }}</div>
    @endif

    <div class="card">
        <h2>Thư mục gốc</h2>
        <div class="toolbar">
            @foreach ($dirs as $d)
                @if ($d['exists'])
                    <a class="btn" href="{{ route('admin.files', ['dir' => $d['name']]) }}">📁 {{ $d['name'] }}</a>
                @else
                    <span class="btn muted" title="Chưa có file nào">📁 {{ $d['name'] }} (trống)</span>
                @endif
            @endforeach
            <span class="spacer"></span>
            <form action="{{ route('admin.files.search') }}" method="GET" class="toolbar" style="margin: 0;">
                <input type="search" name="q" placeholder="Tìm file theo tên / đường dẫn" style="width: 260px;">
                <button class="btn btn-primary" type="submit">Tìm</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Upload gần đây</h2>
        @if ($recent->isEmpty())
            <p class="muted" style="margin: 0;">Chưa có dữ liệu.</p>
        @else
            <table>
                <thead><tr><th>Đường dẫn</th><th>Tên gốc</th><th class="num">Dung lượng</th><th>Nguồn</th><th class="num">Thời gian</th></tr></thead>
                <tbody>
                @foreach ($recent as $f)
                    <tr>
                        <td class="break"><a href="{{ $store->url($f->path) }}" target="_blank" rel="noopener">{{ $f->path }}</a> @if ((int) $f->del === 1) <span class="badge lv-error" title="Web chính đã xoá {{ $f->deleted_at?->format('d/m/Y H:i') }}">Đã xoá</span>@endif</td>
                        <td class="break muted">{{ $f->original_name }}</td>
                        <td class="num">{{ Format::bytes($f->size) }}</td>
                        <td class="muted nowrap">{{ $f->uploaded_by }}</td>
                        <td class="num muted">{{ $f->updated_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Log gần đây</h2>
        @if (empty($logFiles))
            <p class="muted" style="margin: 0;">Chưa có file log.</p>
        @else
            <table>
                <thead><tr><th>File</th><th class="num">Dung lượng</th><th class="num">Cập nhật</th></tr></thead>
                <tbody>
                @foreach ($logFiles as $log)
                    <tr>
                        <td><a href="{{ route('admin.logs', ['file' => $log['name']]) }}">{{ $log['name'] }}</a></td>
                        <td class="num">{{ Format::bytes($log['size']) }}</td>
                        <td class="num muted">{{ Format::date($log['modified']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
