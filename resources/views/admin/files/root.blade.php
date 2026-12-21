@extends('admin.layout')

@section('title', 'Thư mục & file')

@section('content')
    <h1>Thư mục &amp; file</h1>

    <div class="toolbar">
        <form action="{{ route('admin.files.search') }}" method="GET" class="toolbar" style="margin: 0;">
            <input type="search" name="q" placeholder="Tìm file theo tên / đường dẫn" style="width: 300px;">
            <button class="btn btn-primary" type="submit">Tìm</button>
        </form>
    </div>

    <div class="card" style="padding: 0;">
        <table>
            <thead><tr><th>Thư mục gốc</th><th class="num">Số mục bên trong</th></tr></thead>
            <tbody>
            @foreach ($dirs as $d)
                <tr>
                    <td>
                        @if ($d['exists'])
                            <a href="{{ route('admin.files', ['dir' => $d['name']]) }}"><span class="icon">📁</span>{{ $d['name'] }}</a>
                        @else
                            <span class="muted"><span class="icon">📁</span>{{ $d['name'] }} — chưa có file</span>
                        @endif
                    </td>
                    <td class="num">{{ number_format($d['count'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <p class="muted">Các thư mục được phép ghi lấy từ <code>CDN_ALLOWED_DIRS</code> trong .env. Thư mục lưu file: <code>{{ config('cdn.root') }}</code></p>
@endsection
