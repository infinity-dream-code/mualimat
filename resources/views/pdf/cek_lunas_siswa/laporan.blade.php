<!doctype html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Cek Lunas Siswa</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h3 { margin: 0 0 6px 0; font-size: 14px; }
        .filter { margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #444; padding: 3px 5px; vertical-align: top; }
        th { background: #eee; text-align: left; }
        .c { text-align: center; }
    </style>
</head>
<body>
<h3>Laporan Cek Lunas Siswa</h3>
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
        <th class="c" style="width: 28px;">No</th>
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
            <td class="c">{{ !empty($row['status']) ? 'LUNAS' : 'BELUM LUNAS' }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="8" class="c">Data tidak ditemukan</td>
        </tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
