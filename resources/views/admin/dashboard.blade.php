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

    @if ($charts)
        <style>
            .viz-root { --series-1: #257de0; --series-2: #f47230; --grid: #e9ecef; --hover: #f1f3f5; }
            .chart-grid { display: grid; gap: 14px; grid-template-columns: 7fr 5fr; margin-bottom: 18px; }
            .chart-grid > .card { min-width: 0; }
            @media (max-width: 1100px) { .chart-grid { grid-template-columns: 1fr; } }
            .chart-grid .card { margin-bottom: 0; }
            .chart-head { display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap; margin-bottom: 6px; }
            .chart-head h2 { margin: 0; }
            .legend { display: flex; gap: 14px; font-size: 12px; color: var(--muted); }
            .legend i { display: inline-block; vertical-align: middle; margin-right: 5px; }
            .legend .key-bar { width: 10px; height: 10px; border-radius: 2px; background: var(--series-1); }
            .legend .key-line { width: 14px; height: 2px; border-radius: 1px; background: var(--series-2); }
            .chart { position: relative; height: 320px; }
            .chart svg { display: block; overflow: visible; }
            .chart text { font-size: 11px; fill: var(--muted); font-variant-numeric: tabular-nums; }
            .chart-tip { position: absolute; pointer-events: none; background: var(--panel); border: 1px solid var(--border); border-radius: 6px; padding: 6px 9px; font-size: 12px; box-shadow: 0 4px 12px rgba(0,0,0,.08); white-space: nowrap; display: none; z-index: 2; }
            .chart-tip b { display: block; margin-bottom: 2px; }
            .chart-tip i { display: inline-block; vertical-align: middle; margin-right: 5px; }
            .chart-table summary { cursor: pointer; font-size: 12px; color: var(--muted); margin-top: 6px; }
            .chart-table table { margin-top: 6px; font-size: 12px; }
            .chart-table th, .chart-table td { padding: 4px 8px; }
        </style>

        <div class="chart-grid viz-root">
            @foreach ([
                ['key' => 'day', 'title' => 'File ghi nhận theo ngày', 'sub' => '30 ngày gần nhất', 'col' => 'Ngày'],
                ['key' => 'month', 'title' => 'File ghi nhận theo tháng', 'sub' => '12 tháng gần nhất', 'col' => 'Tháng'],
            ] as $c)
                <div class="card">
                    <div class="chart-head">
                        <h2>{{ $c['title'] }}</h2>
                        <span class="muted" style="font-size: 12px;">{{ $c['sub'] }} ({{ $charts[$c['key']][0]['full'] ?? '' }} – {{ last($charts[$c['key']])['full'] ?? '' }})</span>
                        <span class="spacer" style="flex: 1;"></span>
                        <div class="legend">
                            <span><i class="key-bar"></i>Số file</span>
                            <span><i class="key-line"></i>Tổng dung lượng</span>
                        </div>
                    </div>
                    <div class="chart" data-chart="{{ $c['key'] }}" role="img" aria-label="{{ $c['title'] }}, {{ $c['sub'] }}"></div>
                    <details class="chart-table">
                        <summary>Xem bảng số liệu</summary>
                        <table>
                            <thead><tr><th>{{ $c['col'] }}</th><th class="num">Số file</th><th class="num">Dung lượng</th></tr></thead>
                            <tbody>
                            @foreach (array_reverse($charts[$c['key']]) as $row)
                                <tr><td>{{ $row['full'] }}</td><td class="num">{{ number_format($row['count'], 0, ',', '.') }}</td><td class="num">{{ Format::bytes($row['size']) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </details>
                </div>
            @endforeach
        </div>

        <script>
        (function () {
            var DATA = @json($charts);
            var NS = 'http://www.w3.org/2000/svg';
            var fmtNum = function (n, d) { return Number(n).toLocaleString('vi-VN', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); };
            var fmtBytes = function (b) {
                var u = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0;
                while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; }
                return fmtNum(b, i ? 1 : 0) + ' ' + u[i];
            };
            var el = function (tag, attrs, parent) {
                var n = document.createElementNS(NS, tag);
                for (var k in attrs) n.setAttribute(k, attrs[k]);
                if (parent) parent.appendChild(n);
                return n;
            };
            // giá trị lớn nhất "tròn" cho 4 khoảng chia trục
            var niceMax = function (v, integer) {
                if (v <= 0 || (integer && v <= 4)) return 4;
                var step = Math.pow(10, Math.floor(Math.log10(v / 4)));
                return [1, 2, 2.5, 5, 10].map(function (m) { return m * step; }).find(function (s) { return s * 4 >= v; }) * 4;
            };
            // một kiểu nhãn cho cả trục
            var countTick = function (v, max) { return max >= 10000 ? fmtNum(v / 1000, v % 1000 ? 1 : 0) + 'K' : fmtNum(v); };
            var sizeUnit = function (max) {
                var u = [['B', 1], ['KB', 1024], ['MB', 1048576], ['GB', 1073741824], ['TB', 1099511627776]], i = 0;
                while (i < u.length - 1 && max >= u[i + 1][1]) i++;
                return u[i];
            };

            function draw(box) {
                var rows = DATA[box.dataset.chart] || [];
                box.innerHTML = '';
                var W = box.clientWidth, H = box.clientHeight;
                var m = { t: 10, r: 4, b: 24, l: 46 }, gap = 26;
                var pw = W - m.l - m.r, ph = H - m.t - m.b - gap;
                if (pw <= 0 || !rows.length) return;

                // tầng trên: cột số file - tầng dưới: đường tổng dung lượng (cùng trục ngày/tháng, mỗi tầng 1 trục y riêng)
                var p1 = { top: m.t, h: Math.round(ph * 0.55) };
                var p2 = { top: m.t + p1.h + gap, h: ph - p1.h };

                var maxCount = niceMax(Math.max.apply(null, rows.map(function (r) { return r.count; })), true);
                var unit = sizeUnit(Math.max.apply(null, rows.map(function (r) { return r.size; })));
                var maxSize = niceMax(Math.max.apply(null, rows.map(function (r) { return r.size; })) / unit[1]) * unit[1];
                var y1 = function (v) { return p1.top + p1.h - v / maxCount * p1.h; };
                var y2 = function (v) { return p2.top + p2.h - v / maxSize * p2.h; };
                var band = pw / rows.length;
                var cx = function (i) { return m.l + band * i + band / 2; };
                var bw = Math.max(2, Math.min(24, band * 0.62));

                var svg = el('svg', { width: W, height: H, 'aria-hidden': 'true' }, box);

                var hl1 = el('rect', { y: p1.top, height: p1.h, width: band, fill: 'var(--hover)', visibility: 'hidden' }, svg);
                var hl2 = el('rect', { y: p2.top, height: p2.h, width: band, fill: 'var(--hover)', visibility: 'hidden' }, svg);

                var grid = function (panel, y, max, label) {
                    for (var t = 0; t <= 4; t++) {
                        var v = max / 4 * t, yy = Math.round(y(v)) + 0.5;
                        el('line', { x1: m.l, x2: W - m.r, y1: yy, y2: yy, stroke: t ? 'var(--grid)' : '#c9ced4', 'stroke-width': 1 }, svg);
                        el('text', { x: m.l - 6, y: yy + 4, 'text-anchor': 'end' }, svg).textContent = label(v);
                    }
                };
                grid(p1, y1, maxCount, function (v) { return countTick(v, maxCount); });
                var sizeDec = (maxSize / unit[1] / 4) % 1 ? (maxSize / unit[1] / 4 < 0.1 ? 2 : 1) : 0;
                grid(p2, y2, maxSize, function (v) { return fmtNum(v / unit[1], v ? sizeDec : 0) + ' ' + unit[0]; });

                // nhãn trục x (thưa bớt để không chồng chữ)
                // đo độ rộng nhãn dài nhất thật sự để biết có hiện đủ hết nhãn được không
                var probe = el('text', { x: -999, y: -999 }, svg);
                var labelW = Math.max.apply(null, rows.map(function (r) { probe.textContent = r.label; return probe.getComputedTextLength(); })) + 2;
                svg.removeChild(probe);
                var every = Math.max(1, Math.ceil(rows.length / Math.max(1, Math.floor(pw / labelW))));
                rows.forEach(function (r, i) {
                    if ((rows.length - 1 - i) % every === 0) {
                        el('text', { x: cx(i), y: H - 6, 'text-anchor': 'middle' }, svg).textContent = r.label;
                    }
                });

                // cột số file: bo 4px ở đầu, vuông ở đáy
                rows.forEach(function (r, i) {
                    if (!r.count) return;
                    var x0 = cx(i) - bw / 2, y0 = y1(r.count), base = p1.top + p1.h, rr = Math.min(4, bw / 2, base - y0);
                    el('path', {
                        d: 'M' + x0 + ',' + base + 'V' + (y0 + rr) + 'Q' + x0 + ',' + y0 + ' ' + (x0 + rr) + ',' + y0 +
                           'H' + (x0 + bw - rr) + 'Q' + (x0 + bw) + ',' + y0 + ' ' + (x0 + bw) + ',' + (y0 + rr) + 'V' + base + 'Z',
                        fill: 'var(--series-1)'
                    }, svg);
                });

                // đường tổng dung lượng
                el('polyline', {
                    points: rows.map(function (r, i) { return cx(i) + ',' + y2(r.size); }).join(' '),
                    fill: 'none', stroke: 'var(--series-2)', 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round'
                }, svg);
                var dot = el('circle', { r: 4.5, fill: 'var(--series-2)', stroke: 'var(--panel)', 'stroke-width': 2, visibility: 'hidden' }, svg);

                // tooltip
                var tip = document.createElement('div');
                tip.className = 'chart-tip';
                box.appendChild(tip);
                var line = function (key, text) {
                    var d = document.createElement('div'), k = document.createElement('i');
                    k.className = key; d.appendChild(k); d.appendChild(document.createTextNode(text)); return d;
                };

                var hit = el('rect', { x: m.l, y: 0, width: pw, height: H, fill: 'transparent' }, svg);
                hit.addEventListener('mousemove', function (ev) {
                    var rect = svg.getBoundingClientRect();
                    var i = Math.max(0, Math.min(rows.length - 1, Math.floor((ev.clientX - rect.left - m.l) / band)));
                    var r = rows[i], x = m.l + band * i;
                    hl1.setAttribute('x', x); hl1.setAttribute('visibility', 'visible');
                    hl2.setAttribute('x', x); hl2.setAttribute('visibility', 'visible');
                    dot.setAttribute('cx', cx(i)); dot.setAttribute('cy', y2(r.size)); dot.setAttribute('visibility', 'visible');
                    tip.innerHTML = '';
                    var b = document.createElement('b'); b.textContent = r.full; tip.appendChild(b);
                    tip.appendChild(line('key-bar', fmtNum(r.count) + ' file'));
                    tip.appendChild(line('key-line', fmtBytes(r.size)));
                    tip.style.display = 'block';
                    var left = cx(i) + 12;
                    if (left + tip.offsetWidth > W) left = cx(i) - 12 - tip.offsetWidth;
                    tip.style.left = left + 'px';
                    tip.style.top = Math.max(0, Math.min(ev.clientY - rect.top - tip.offsetHeight / 2, H - tip.offsetHeight)) + 'px';
                });
                hit.addEventListener('mouseleave', function () {
                    tip.style.display = 'none';
                    [hl1, hl2, dot].forEach(function (n) { n.setAttribute('visibility', 'hidden'); });
                });
            }

            var boxes = document.querySelectorAll('.chart[data-chart]');
            var drawAll = function () { boxes.forEach(draw); };
            drawAll();
            var timer;
            window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(drawAll, 150); });
        })();
        </script>
    @endif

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
                        <td class="break"><a href="{{ $store->url($f->path) }}" target="_blank" rel="noopener">{{ $f->path }}</a> @if ($f->deleted_at) <span class="badge lv-error" title="Web chính đã xoá {{ $f->deleted_at->format('d/m/Y H:i') }}">Đã xoá</span>@endif</td>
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
