@extends('admin.layout')
@php use App\Support\Format; @endphp

@section('title', $dir)

@section('content')
    <div class="crumbs">
        <a href="{{ route('admin.files') }}">Gốc</a>
        @foreach ($breadcrumbs as $crumb)
            <span class="sep">/</span>
            @if ($loop->last)
                <strong>{{ $crumb['name'] }}</strong>
            @else
                <a href="{{ route('admin.files', ['dir' => $crumb['path']]) }}">{{ $crumb['name'] }}</a>
            @endif
        @endforeach
    </div>

    <form class="toolbar" method="GET" action="{{ route('admin.files') }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <input type="search" name="q" value="{{ $q }}" placeholder="Lọc theo tên trong thư mục này" style="width: 260px;">
        <select name="sort" onchange="this.form.submit()">
            <option value="name" @selected($sort === 'name')>Sắp xếp theo tên</option>
            <option value="new" @selected($sort === 'new')>Mới nhất trước</option>
        </select>
        <button class="btn btn-primary" type="submit">Lọc</button>
        @if ($q !== '')
            <a class="btn" href="{{ route('admin.files', ['dir' => $dir, 'sort' => $sort]) }}">Bỏ lọc</a>
        @endif
        <span class="spacer"></span>
        <span class="muted">{{ number_format($dirCount, 0, ',', '.') }} thư mục · {{ number_format($fileCount, 0, ',', '.') }} file</span>
    </form>

    <div class="card" style="padding: 0;">
        <table>
            <thead>
            <tr>
                <th style="width: 60px;"></th>
                <th>Tên</th>
                <th class="num">Dung lượng</th>
                <th class="num">Sửa lần cuối</th>
                <th class="num"></th>
            </tr>
            </thead>
            <tbody>
            @if ($parent !== '' || $dir !== '')
                <tr>
                    <td></td>
                    <td colspan="4"><a href="{{ route('admin.files', ['dir' => $parent]) }}"><span class="icon">↩</span>.. (lên 1 cấp)</a></td>
                </tr>
            @endif

            @forelse ($items as $item)
                @if ($item['type'] === 'dir')
                    <tr>
                        <td><div class="ext" style="background: #fff4d6; color: #b7791f; font-size: 18px;">📁</div></td>
                        <td class="break"><a href="{{ route('admin.files', ['dir' => $item['path']]) }}"><strong>{{ $item['name'] }}</strong></a></td>
                        <td class="num muted">—</td>
                        <td class="num muted">{{ Format::date($item['modified']) }}</td>
                        <td></td>
                    </tr>
                @else
                    <tr>
                        <td>
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener">
                                @if ($item['is_image'])
                                    <img class="thumb" src="{{ $item['url'] }}" alt="" loading="lazy">
                                @else
                                    <span class="ext">{{ $item['ext'] !== '' ? \Illuminate\Support\Str::limit($item['ext'], 4, '') : 'file' }}</span>
                                @endif
                            </a>
                        </td>
                        <td class="break">
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener">{{ $item['name'] }}</a>
                            <div class="muted" style="font-size: 12px;">{{ $item['path'] }}</div>
                        </td>
                        <td class="num">{{ Format::bytes($item['size']) }}</td>
                        <td class="num muted">{{ Format::date($item['modified']) }}</td>
                        <td class="num">
                            <button class="btn btn-sm" type="button" data-copy="{{ $item['url'] }}">Copy link</button>
                            <a class="btn btn-sm" href="{{ route('admin.files.download', ['path' => $item['path']]) }}">Tải</a>
                        </td>
                    </tr>
                @endif
            @empty
                <tr><td colspan="5" class="muted" style="padding: 20px; text-align: center;">Thư mục trống{{ $q !== '' ? ' hoặc không có mục nào khớp bộ lọc' : '' }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $items->links() }}

    <script>
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                navigator.clipboard.writeText(btn.dataset.copy).then(function () {
                    var old = btn.textContent;
                    btn.textContent = 'Đã copy';
                    setTimeout(function () { btn.textContent = old; }, 1200);
                });
            });
        });
    </script>
@endsection
