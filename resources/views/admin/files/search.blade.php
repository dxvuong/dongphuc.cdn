@extends('admin.layout')
@php use App\Support\Format; @endphp

@section('title', 'Tìm file')

@section('content')
    <h1>Tìm file</h1>

    <form class="toolbar" method="GET" action="{{ route('admin.files.search') }}">
        <input type="search" name="q" value="{{ $q }}" placeholder="Đường dẫn, tên file, table hoặc id record" style="width: 340px;" autofocus>
        <button class="btn btn-primary" type="submit">Tìm</button>
        <span class="muted">Tìm trong bảng <code>cdn_files</code>. File copy thủ công cần chạy <code>php artisan cdn:index</code> mới tìm được.</span>
    </form>

    @if ($dbError)
        <div class="alert alert-warning">Không đọc được database: {{ \Illuminate\Support\Str::limit($dbError, 200) }}</div>
    @endif

    @if ($results)
        <p class="muted">{{ number_format($results->total(), 0, ',', '.') }} kết quả</p>
        <div class="card" style="padding: 0;">
            <table>
                <thead><tr><th>Đường dẫn</th><th>Nguồn (web chính)</th><th>Tên gốc</th><th class="num">Dung lượng</th><th class="num">Cập nhật</th><th></th></tr></thead>
                <tbody>
                @forelse ($results as $f)
                    <tr>
                        <td class="break"><a href="{{ $store->url($f->path) }}" target="_blank" rel="noopener">{{ $f->path }}</a> @if ((int) $f->del === 1) <span class="badge lv-error" title="Web chính đã xoá {{ $f->deleted_at?->format('d/m/Y H:i') }}">Đã xoá</span>@endif</td>
                        <td class="break muted">{{ $f->table_name }}{{ $f->table_id !== null ? ' #'.$f->table_id : '' }}</td>
                        <td class="break muted">{{ $f->original_name }}</td>
                        <td class="num">{{ Format::bytes($f->size) }}</td>
                        <td class="num muted">{{ $f->updated_at?->format('d/m/Y H:i') }}</td>
                        <td class="num nowrap">
                            @php $parentDir = dirname($f->path); @endphp
                            <a class="btn btn-sm" href="{{ route('admin.files', ['dir' => $parentDir]) }}">Mở thư mục</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted" style="padding: 20px; text-align: center;">Không tìm thấy file nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $results->links() }}
    @endif
@endsection
