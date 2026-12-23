@extends('admin.layout')
@php use App\Support\Format; @endphp

@section('title', 'Danh sách file')

@section('content')
    <h1>Danh sách file</h1>

    @if ($dbError)
        <div class="alert alert-warning">Không đọc được database: {{ \Illuminate\Support\Str::limit($dbError, 200) }}</div>
    @else
        <div class="card">
            <style>
                .input-date { border: 1px solid var(--border); border-radius: 6px; padding: 5px 8px; font: inherit; background: #fff; }
            </style>
            <div class="toolbar">
                @foreach (['all' => 'Tất cả', 'active' => 'Đang hoạt động', 'deleted' => 'Đã xoá'] as $key => $label)
                    <a class="btn {{ $status === $key ? 'btn-primary' : '' }}" href="{{ route('admin.file-list', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $q, 'per_page' => $perPage === $perPageDefault ? null : $perPage]) + ($macDinhNgay ? [] : ['tu_ngay' => $tuNgay ?? '', 'den_ngay' => $denNgay ?? ''])) }}">{{ $label }}</a>
                @endforeach
                <form method="GET" action="{{ route('admin.file-list') }}" class="toolbar" style="margin: 0 0 0 8px;">
                    @if ($status !== 'all')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <input type="search" name="q" value="{{ $q }}" placeholder="Tên file hoặc table_id" style="width: 240px;">
                    <input type="date" name="tu_ngay" value="{{ $tuNgay }}" title="Từ ngày" class="input-date">
                    <span class="muted">–</span>
                    <input type="date" name="den_ngay" value="{{ $denNgay }}" title="Đến ngày" class="input-date">
                    <select name="per_page" onchange="this.form.submit()" title="Số file mỗi trang">
                        @foreach ($perPageOptions as $n)
                            <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} / trang</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Tìm</button>
                    @if ($q !== '' || ! $macDinhNgay)
                        <a class="btn" href="{{ route('admin.file-list', array_filter(['status' => $status === 'all' ? null : $status, 'per_page' => $perPage === $perPageDefault ? null : $perPage])) }}">Xoá tìm</a>
                    @endif
                </form>
                <span class="spacer"></span>
                <span>Tổng file hiện có: <b>{{ number_format($counts['active'], 0, ',', '.') }}</b></span>
                <span class="muted">·</span>
                <span>Đã xoá: <b>{{ number_format($counts['deleted'], 0, ',', '.') }}</b></span>
            </div>

            @if ($files->isEmpty())
                <p class="muted" style="margin: 0;">Không có file nào.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Đường dẫn</th>
                            <th>Tên gốc</th>
                            <th class="num">Dung lượng</th>
                            <th>Nguồn</th>
                            <th>table_name</th>
                            <th class="num">table_id</th>
                            <th class="num">Ngày xoá</th>
                            <th class="num">Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($files as $f)
                        <tr>
                            <td class="break"><a href="{{ $store->url($f->path) }}" target="_blank" rel="noopener">{{ $f->path }}</a> @if ($f->deleted_at) <span class="badge lv-error">Đã xoá</span>@endif</td>
                            <td class="break muted">{{ $f->original_name }}</td>
                            <td class="num">{{ Format::bytes($f->size) }}</td>
                            <td class="muted nowrap">{{ $f->uploaded_by }}</td>
                            <td class="muted break">{{ $f->table_name ?? '—' }}</td>
                            <td class="num muted">{{ $f->table_id ?? '—' }}</td>
                            <td class="num muted">{{ $f->deleted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="num muted">{{ $f->updated_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                {{ $files->links() }}
            @endif
        </div>
    @endif
@endsection
