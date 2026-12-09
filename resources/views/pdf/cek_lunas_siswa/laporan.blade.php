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
        .btn:disabled { opacity: .65; cursor: wait; }
        .btn-save { background: #0b5fff; color: #fff; }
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
    </style>
</head>
<body>
<div class="toolbar">
    <div>
        <h1>Preview Laporan Cek Lunas Siswa</h1>
        <div class="meta">{{ count($rows) }} baris — klik <strong>Simpan PDF</strong> untuk unduh file</div>
    </div>
    <div>
        <button type="button" class="btn btn-save" id="btn-save-pdf">Simpan PDF</button>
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
            <th>Periode</th>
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
                <td>{{ $row['BILLAC'] ?? '-' }}</td>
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
                <td colspan="9" class="c">Data tidak ditemukan</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.12/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.12/vfs_fonts.min.js"></script>
<script>
    const reportRows = @json($rows);
    const reportFilter = @json($filter ?? []);

    function filterLabel() {
        const parts = [];
        Object.keys(reportFilter || {}).forEach((k) => {
            const v = reportFilter[k];
            if (v === null || v === '' || String(v).toLowerCase() === 'all' || Array.isArray(v)) return;
            parts.push(k.replace(/_/g, ' ') + ': ' + v);
        });
        return parts.length ? ('Filter: ' + parts.join(' | ')) : '';
    }

    function buildTableBody() {
        const body = [[
            { text: 'No', style: 'th', alignment: 'center' },
            { text: 'Thn Akademik', style: 'th' },
            { text: 'Periode', style: 'th' },
            { text: 'NIS', style: 'th' },
            { text: 'Nama Siswa', style: 'th' },
            { text: 'Nama Tagihan', style: 'th' },
            { text: 'Kelas', style: 'th' },
            { text: 'Unit', style: 'th' },
            { text: 'Status', style: 'th', alignment: 'center' },
        ]];

        (reportRows || []).forEach((row, i) => {
            const lunas = !!row.status;
            body.push([
                { text: String(i + 1), alignment: 'center' },
                row.BTA || '-',
                row.BILLAC || '-',
                row.nocust || '-',
                row.nmcust || '-',
                row.BILLNM || '-',
                row.kelas_display || '-',
                row.CODE02 || '-',
                {
                    text: lunas ? 'LUNAS' : 'BELUM LUNAS',
                    alignment: 'center',
                    color: lunas ? '#146c43' : '#b02a37',
                    bold: true,
                },
            ]);
        });

        return body;
    }

    function savePdf() {
        const btn = document.getElementById('btn-save-pdf');
        if (!reportRows || !reportRows.length) {
            alert('Tidak ada data untuk disimpan.');
            return;
        }
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const docDefinition = {
                pageOrientation: 'landscape',
                pageSize: 'A4',
                pageMargins: [18, 18, 18, 18],
                defaultStyle: { fontSize: 8 },
                content: [
                    { text: 'Laporan Cek Lunas Siswa', style: 'title' },
                    { text: filterLabel(), margin: [0, 2, 0, 8], color: '#555', fontSize: 8 },
                    {
                        table: {
                            headerRows: 1,
                            widths: [22, 60, 50, 50, '*', '*', 55, 35, 55],
                            body: buildTableBody(),
                        },
                        layout: {
                            hLineWidth: () => 0.4,
                            vLineWidth: () => 0.4,
                            hLineColor: () => '#444',
                            vLineColor: () => '#444',
                            paddingLeft: () => 3,
                            paddingRight: () => 3,
                            paddingTop: () => 2,
                            paddingBottom: () => 2,
                        },
                    },
                ],
                styles: {
                    title: { fontSize: 13, bold: true, margin: [0, 0, 0, 2] },
                    th: { bold: true, fillColor: '#eeeeee' },
                },
            };

            pdfMake.createPdf(docDefinition).download('cek-lunas-siswa.pdf', function () {
                btn.disabled = false;
                btn.textContent = 'Simpan PDF';
            });
        } catch (err) {
            console.error(err);
            alert('Gagal menyimpan PDF. Coba lagi.');
            btn.disabled = false;
            btn.textContent = 'Simpan PDF';
        }
    }

    document.getElementById('btn-save-pdf').addEventListener('click', savePdf);
</script>
</body>
</html>
