@extends('admin.layout')
@php use App\Support\Format; @endphp

@section('title', 'Log')

@section('content')
    <h1>Log</h1>

    @if (empty($files))
        <div class="card"><p class="muted" style="margin: 0;">Chưa có file log nào trong <code>storage/logs</code>.</p></div>
    @else
        <form class="toolbar" method="GET" action="{{ route('admin.logs') }}">
            <select name="file" onchange="this.form.submit()">
                @foreach ($files as $f)
                    <option value="{{ $f['name'] }}" @selected($f['name'] === $file)>{{ $f['name'] }} ({{ Format::bytes($f['size']) }})</option>
                @endforeach
            </select>
            <select name="level" onchange="this.form.submit()">
                <option value="">Tất cả mức</option>
                @foreach ($levels as $lv)
                    <option value="{{ $lv }}" @selected($lv === $level)>{{ ucfirst($lv) }} ({{ $counts[$lv] ?? 0 }})</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $q }}" placeholder="Tìm trong nội dung log" style="width: 240px;">
            <button class="btn btn-primary" type="submit">Lọc</button>
            @if ($level || $q !== '')
                <a class="btn" href="{{ route('admin.logs', ['file' => $file]) }}">Bỏ lọc</a>
            @endif
            <span class="spacer"></span>
            @if ($file)
                <a class="btn" href="{{ route('admin.logs.download', ['file' => $file]) }}">Tải file</a>
            @endif
        </form>

        @if ($file)
            <form method="POST" action="{{ route('admin.logs.delete') }}" class="toolbar" onsubmit="return confirm('Xóa file log {{ $file }}?');" style="margin-top: -6px;">
                @csrf
                <input type="hidden" name="file" value="{{ $file }}">
                <button class="btn btn-sm btn-danger" type="submit">Xóa file log này</button>
            </form>
        @endif

        @if ($truncated)
            <div class="alert alert-warning">File log lớn, chỉ hiển thị {{ Format::bytes($maxRead) }} cuối cùng. Tải file để xem đầy đủ.</div>
        @endif

        <div class="card" style="padding: 0;">
            <table>
                <thead><tr><th style="width: 90px;">Mức</th><th style="width: 160px;">Thời gian</th><th>Nội dung</th></tr></thead>
                <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td><span class="badge lv-{{ $entry['level'] }}">{{ $entry['level'] }}</span></td>
                        <td class="nowrap muted">{{ $entry['date'] }}</td>
                        <td>
                            <div class="log-msg">{{ \Illuminate\Support\Str::limit($entry['message'], 1500) }}</div>
                            @if ($entry['stack'] !== '')
                                <details>
                                    <summary>Chi tiết / stack trace</summary>
                                    <pre class="stack">{{ $entry['stack'] }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted" style="padding: 20px; text-align: center;">Không có dòng log nào{{ ($level || $q !== '') ? ' khớp bộ lọc' : '' }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $entries->links() }}
    @endif
@endsection
