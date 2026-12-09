<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Cek Lunas Siswa</title>
    <style>
        :root {
            --ink: #1a1a1a;
            --muted: #555;
            --line: #333;
            --bg: #f7f7f5;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, sans-serif;
            color: var(--ink);
            background: var(--bg);
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #fff;
            border-bottom: 1px solid #ddd;
        }
        .toolbar h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 650;
        }
        .toolbar .meta { color: var(--muted); font-size: 13px; }
        .btn {
            border: 0;
            border-radius: 8px;
            padding: 9px 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-print { background: #0b5fff; color: #fff; }
        .btn-close { background: #ececec; color: #222; }
        .sheet {
            max-width: 1200px;
            margin: 16px auto 32px;
            background: #fff;
            padding: 18px 20px 28px;
            box-shadow: 0 1px 8px rgba(0,0,0,.06);
        }
        h2 { margin: 0 0 8px; font-size: 18px; }
        .filter { margin-bottom: 12px; font-size: 13px; color: var(--muted); }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid var(--line); padding: 4px 6px; vertical-align: top; }
        th { background: #efefef; text-align: left; }
        .c { text-align: center; }
        .lunas { color: #146c43; font-weight: 700; }
        .belum { color: #b02a37; font-weight: 700; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; max-width: none; box-shadow: none; padding: 0; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <div>
        <h1>Preview Laporan Cek Lunas Siswa</h1>
        <div class="meta">{{ count($rows) }} baris — gunakan Cetak / Save as PDF dari browser</div>
    </div>
    <div>
        <button type="button" class="btn btn-print" onclick="window.print()">Cetak / PDF</button>
        <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="sheet">
    <h2>Laporan Cek Lunas Siswa</h2>
    @if(!empty($filter) && is_array($filter))
        <div class="filter">
            Filter:
            @foreach($filter as $k => $v)
                @if($v !== null && $v !== '' && !(is_string($v) && strtolower($v) === 'all') && !is_array($v))
                    <strong>{{ str_replace('_', ' ', ucfirst((string) $k)) }}</strong>: {{ $v }} &nbsp;
                @endif
            @endforeach
        </div>
    @endif

    <table>
        <thead>
        <tr>
            <th class="c" style="width:28px;">No</th>
            <th>Thn Akademik</th>
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>Nama Tagihan</th>
            <th>Kelas</th>
            <th>Unit</th>
            <th class="c">Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $row['BTA'] ?? '-' }}</td>
                <td>{{ $row['nocust'] ?? '-' }}</td>
                <td>{{ $row['nmcust'] ?? '-' }}</td>
                <td>{{ $row['BILLNM'] ?? '-' }}</td>
                <td>{{ $row['kelas_display'] ?? '-' }}</td>
                <td>{{ $row['CODE02'] ?? '-' }}</td>
                <td class="c">
                    @if(!empty($row['status']))
                        <span class="lunas">LUNAS</span>
                    @else
                        <span class="belum">BELUM LUNAS</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="c">Data tidak ditemukan</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
