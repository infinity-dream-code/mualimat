@extends('layouts.admin_new')
@section('title',$dataTitle??$mainTitle??$title??'')
@section('style')
    <link rel="stylesheet" href="{{asset('main/libs/select2/select2.css')}}">
    <link rel="stylesheet" href="{{asset('main/libs/datatables-bs5/datatables.bootstrap5.css')}}">
    <link rel="stylesheet" href="{{asset('main/libs/datatables-responsive-bs5/responsive.bootstrap5.css')}}">
    <link rel="stylesheet" href="{{asset('main/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.css')}}">
    <style>
        .select2-container--default .select2-results__option[aria-disabled=true] {
            display: none;
        }
    </style>
@endsection
@section('content')
    <h3 class="page-heading d-flex text-gray-900 fw-bold flex-column justify-content-center my-0">
        @if(isset($dataTitle) && isset($mainTitle) && $mainTitle != $dataTitle)
            {{$mainTitle .' - '.$dataTitle}}
        @else
            {{$mainTitle??$title??''}}
        @endif
    </h3>
    <ul class="breadcrumb breadcrumb-style2">
        <li class="breadcrumb-item">
            <a href="{{route('admin.index')}}" class="text-hover-primary">Beranda</a>
        </li>
        @if(isset($title))
            <li class="breadcrumb-item">
                {{$title}}
            </li>
        @endif
        @if(isset($mainTitle))
            <li class="breadcrumb-item">
                {{$mainTitle}}
            </li>
        @endif
        @if(isset($dataTitle) && isset($mainTitle) && $mainTitle != $dataTitle)
            <li class="breadcrumb-item active">
                {{$dataTitle}}
            </li>
        @endif
    </ul>

    <div class="card">
        <div class="card-header">
            <div class="row mb-3">
                <h5 class="mb-0 me-2">{{($dataTitle??$mainTitle??$title)}}</h5>
            </div>
        </div>
        <div class="card-body">
            <div class="row px-5 mb-2">
                <ul class="list-group list-group-timeline">
                    <li class="list-group-item list-group-timeline-danger">
                        <strong>Pastikan telah mengisi Tanggal Transaksi!</strong>
                    </li>
                    <li class="list-group-item list-group-timeline-danger">
                        <strong>Pastikan browser anda tidak memblokir <i>POP-UP</i>!</strong>
                    </li>
                </ul>
            </div>
            <form id="rekapForm">
                <fieldset class="form-fieldset">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="mb-5">
                                <label class="form-label" for="dari-tanggal">Tanggal Transaksi
                                    <small class="text-muted">(bisa dikosongkan — tombol Hapus)</small></label>
                                <input type="text" id="tanggal-transaksi" name="filter[tanggal-transaksi]"
                                       placeholder="tanggal/bulan/tahun"
                                       class="form-control" autocomplete="false" inputmode="numeric"/>
                            </div>
                            <div class="mb-5">
                                <label class="form-label" for="tahun_akademik">
                                    Tahun Akademik
                                </label>
                                <select class="form-select" id="tahun_akademik"
                                        name="filter[tahun_akademik]"
                                        data-control="select2"
                                        data-placeholder="Pilih Tahun Akademik">
                                    <option value="all">Semua</option>
                                    @isset($thn_aka)
                                        @foreach($thn_aka as $item)
                                            <option
                                                value="{{$item->thn_aka}}">{{$item->thn_aka}}</option>
                                        @endforeach
                                    @else
                                        <option>data kosong</option>
                                    @endisset
                                </select>
                            </div>
                            <div class="mb-5">
                                <label class="form-label" for="post">
                                    Post Tagihan
                                </label>
                                <select class="form-select" id="post"
                                        name="filter[post][]"
                                        data-control="select2"
                                        data-placeholder="Pilih Tagihan"
                                        multiple="multiple">
                                    <option value="all">Semua</option>
                                    @isset($post)
                                        @foreach($post as $item)
                                            <option
                                                value="{{$item->tagihan}}">{{$item->tagihan}}</option>
                                        @endforeach
                                    @else
                                        <option>data kosong</option>
                                    @endisset
                                </select>
                            </div>
                            <div class="mb-5">
                                <label class="form-label" for="metode_bayar">
                                    Metode Pembayaran
                                </label>
                                <select class="form-select" id="metode_bayar"
                                        name="filter[metode_bayar]"
                                        data-control="select2"
                                        data-placeholder="Pilih Tagihan">
                                    @isset($metode_bayar)
                                        <option value="all">Semua</option>
                                        @foreach($metode_bayar as $key => $item)
                                            <option
                                                value="{{$key}}">{{$item}}</option>
                                        @endforeach
                                    @else
                                        <option>data kosong</option>
                                    @endisset
                                </select>
                            </div>
                        </div>
                        <div class="col">
                            <div class="col mb-5">
                                <label class="form-label" for="filter[angkatan]]">
                                    Angkatan Siswa
                                </label>
                                <select class="form-select" id="filter[angkatan]"
                                        name="filter[angkatan]"
                                        data-control="select2"
                                        data-placeholder="Pilih Angkatan Siswa">
                                    <option value="all">Semua</option>
                                    @isset($thn_aka)
                                        @foreach($thn_aka as $item)
                                            <option
                                                value="{{$item->thn_aka}}">{{$item->thn_aka}}</option>
                                        @endforeach
                                    @else
                                        <option>data kosong</option>
                                    @endisset
                                </select>
                            </div>
                            <div class="col mb-5">
                                <label class="form-label" for="filter[unit]">
                                    Tingkat
                                </label>
                                <select class="form-select" id="filter[unit]" name="filter[unit]"
                                        data-control="select2" data-placeholder="Pilih unit">
                                    <option value="all">Semua</option>
                                    @isset($unit)
                                        @foreach($unit as $item)
                                            <option
                                                value="{{$item->CODE01}}" data-group="{{$item->DESC01}}">{{$item->DESC01}}</option>
                                        @endforeach
                                    @else
                                        <option>data kosong</option>
                                    @endisset
                                </select>
                            </div>
                            <div class="col mb-5">
                                <label class="form-label" for="filter[kelas]">
                                    Kelas
                                </label>
                                <select class="form-select" id="filter[kelas]" name="filter[kelas]"
                                        data-control="select2" data-placeholder="Pilih Kelas">
                                    <option value="all">Semua</option>
                                    @isset($kelas)
                                        @foreach($kelas as $item)
                                            <option
                                                value="{{$item->unit}}~{{$item->jenjang}}~{{$item->kelas}}" data-group="{{$item->unit}}">
                                                {{$item->unit}} - {{$item->jenjang}} {{$item->kelas}}
                                            </option>
                                        @endforeach
                                    @else
                                        <option>data kosong</option>
                                    @endisset
                                </select>
                            </div>
                            <div class="col mb-5">
                                <label class="form-label" for="filter[siswa]">
                                    Siswa
                                </label>
                                <input class="form-control" id="filter[siswa]" name="filter[siswa]"
                                       placeholder="Masukkan NIS/NAMA Siswa" data-placeholder="Pilih siswa">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="d-flex justify-content-center flex-column flex-md-row justify-content-md-end gap-4">
                            <button type="button" class="btn btn-facebook btn-print-rekap" id="btn-print-rekap">
                                <span class="ri-file-text-line me-2"></span>
                                Cetak Rekap
                            </button>
                            <button type="reset" class="btn btn-secondary" disabled>
                                <span class="ri-reset-left-line me-2"></span>
                                Reset
                            </button>
                            <button type="submit" class="btn btn-primary" disabled>
                                <span class="ri-search-line me-2"></span>
                                Cari
                            </button>
                        </div>
                    </div>
                </fieldset>
            </form>
        </div>
        <div class="card-datatable table-responsive text-nowrap">
            <table class="table table-sm table-bordered table-hover"
                   id="main_table">
                <thead class="table-light">

                </thead>
                <tbody>

                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('script')
    <script src="{{asset('main/libs/select2/select2.js')}}"></script>
    <script src="{{asset('main/libs/datatables-bs5/datatables-bootstrap5.js')}}"></script>
    <script src="{{asset('js/datatableCustom/Datatable-0-4.min.js')}}?v=20261217-onlinevabmi"></script>
    <script src="{{asset('main/libs/moment/moment.js')}}"></script>
    <script src="{{asset('main/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.js')}}"></script>

    <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

    <script type="text/javascript" defer>
        const select2 = $(`[data-control='select2']`);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let dtOptions = {
            tableId: 'main_table',
            formId: 'rekapForm',
            columnUrl: '{{($columnsUrl??null)}}',
            dataUrl: '{{($datasUrl??null)}}',
            totalsUrl: '{{ route('admin.rekap-penerimaan.get-totals') }}',
            dataColumns: [],
            thead: true,
            tfoot: true,
            paging: true,
            searching: true,
            fixedHeader: false,
            select: false,
            cache: true,
            pageLength: 10, maxTotalsRecords: 1000,
            lengthMenu: [10, 25, 50, 75, 100],
            buttons: ['copy', 'excel', 'pdf'],
        };

        document.addEventListener("DOMContentLoaded", function () {
            if (dtOptions.dataUrl && dtOptions.columnUrl) {
                getDT(dtOptions);
                if (dtOptions.formId) {
                    let filterForm = $(`#${dtOptions.formId}`);
                    filterForm.on('submit', function (e) {
                        e.preventDefault();
                        dataReFilter(dtOptions.tableId);
                    });
                    filterForm.on('reset', function (e) {
                        setTimeout(function () {
                            dataReFilter(dtOptions.tableId);
                            const select2InForm = select2.filter(`#${dtOptions.formId} [data-control='select2']`);
                            if (select2InForm.length) {
                                select2InForm.each(function () {
                                    let $this = $(this);
                                    $this.trigger('change');
                                });
                            }
                        }, 0)
                    });
                }
            }

            if (select2.length) {
                select2.each(function () {
                    let $this = $(this);
                    // select2Focus($this);
                    $this.wrap('<div class="position-relative"></div>').select2({
                        placeholder: 'Select value',
                        dropdownParent: $this.parent()
                    });
                });
            }

            $("[name='filter[unit]']").on('change', function () {
                const selectedGroup = $(this).find(':selected').data('group');
                if(!selectedGroup) return;
                const $kelasSelect = $("[name='filter[kelas]']");
                if($(this).val() === 'all'){
                    $kelasSelect.find('option').each(function () {
                        $(this).prop('disabled', false);
                    });
                }else{
                    $kelasSelect.find('option').each(function () {
                        const group = $(this).data('group');
                        if (!group) return;
                        $(this).prop('disabled', group.toLowerCase() !== selectedGroup.toLowerCase());
                    });
                }
                $kelasSelect.val('all').trigger('change.select2');
            });

            const $postInput = $('#post');
            $postInput.on('select2:select', function(e) {
                if (e.params.data.id === 'all') {
                    $('#post option').prop('selected', true);
                    $postInput.trigger('change');
                }
            });

            $postInput.on('select2:unselect', function (e) {
                if (e.params.data.id === 'all') {
                    let selected = $postInput.val() || [];
                    if (selected.length > 0) {
                        $postInput.val([selected[0]]).trigger('change');
                    } else {
                        $postInput.val(null).trigger('change');
                    }
                }
            });

            $postInput.on('change', function () {
                let selected = $postInput.val();
                if (!selected || selected.length === 0) {
                    let fallbackOption = $('#post option:not([value="all"])').first().val();
                    if (fallbackOption) {
                        $postInput.val([fallbackOption]).trigger('change');
                    }
                }
            });

            let startOfMonth = moment().startOf('month');
            let today = moment();
            let date = $('#tanggal-transaksi');
            date.daterangepicker({
                startDate: startOfMonth,
                endDate: today,
                autoUpdateInput: false,
                todayHighlight: true,
                autoclose: true,
                locale: {
                    format: 'DD-MM-YYYY',
                    separator: " - ",
                    applyLabel: "Terapkan",
                    cancelLabel: "Hapus",
                    fromLabel: "Dari",
                    toLabel: "Ke",
                    customRangeLabel: "Kustom",
                    daysOfWeek: ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"],
                    monthNames: ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"],
                    firstDay: 0,
                },
                maxDate: moment()
            }, function (start, end) {
                let duration = end.diff(start, 'days');
                if (duration > 100) {
                    warningAlert("Maksimal 100 hari.");
                    date.data('daterangepicker').setStartDate(start);
                    date.data('daterangepicker').setEndDate(start.clone().add(6, 'days'));
                }
            });

            // default isi, tapi bisa dikosongkan (tombol Hapus / hapus manual)
            date.val(startOfMonth.format('DD-MM-YYYY') + ' - ' + today.format('DD-MM-YYYY'));

            date.on('apply.daterangepicker', function (ev, picker) {
                if (picker.startDate && picker.endDate) {
                    $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
                }
            });

            date.on('cancel.daterangepicker', function () {
                $(this).val('');
            });

            function kelasColumnLabel(it) {
                let label = String(it.jenjang || '').trim();
                const kls = String(it.kelas || '').trim();
                // hindari "VII A A" jika jenjang sudah memuat kelas
                if (kls && !label.toUpperCase().split(/\s+/).includes(kls.toUpperCase())) {
                    label = `${label} ${kls}`.trim();
                }
                return label || String(it.id);
            }

            function formatPeriodeLabel(raw) {
                const v = String(raw ?? '').trim();
                if (!v || v === '-' || v.startsWith('0000')) return '-';
                if (/^\d{4}$/.test(v)) return v;
                if (/^\d{6}$/.test(v)) {
                    const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                    const year = Number(v.slice(0, 4));
                    const month = Number(v.slice(4, 6));
                    if (month >= 1 && month <= 12) return `${months[month - 1]} ${year}`;
                }
                return v;
            }

            function generateTableRow(data, kelas) {
                const kelasLabels = kelas.map((it) => ({
                    id: it.id,
                    label: kelasColumnLabel(it),
                }));

                // Merge: Thn + Kode + Nama Post + Nama Tagihan + Periode
                const merged = {};
                (data || []).forEach((s) => {
                    const thn = String(s.BTA ?? '').trim();
                    const kode = String(s.KodeAkun ?? '').trim();
                    const namaPost = String(s.NamaAkun ?? '').trim();
                    const namaTagihan = String(s.bill_name ?? '').trim();
                    const periodeRaw = String(s.BILLAC ?? '').trim();
                    const key = [thn, kode, namaPost, namaTagihan, periodeRaw].join('|').toUpperCase();

                    if (!merged[key]) {
                        merged[key] = {
                            Thn: thn,
                            Kode: kode,
                            "Nama Post": namaPost,
                            "Nama Tagihan": namaTagihan,
                            Periode: formatPeriodeLabel(periodeRaw),
                            _periodeSort: periodeRaw || '',
                        };
                        kelasLabels.forEach(({ label }) => {
                            merged[key][label] = 0;
                        });
                        merged[key].Total = 0;
                    }

                    let rowTotal = 0;
                    kelasLabels.forEach(({ id, label }) => {
                        const amount = Number(s[id] ?? 0);
                        merged[key][label] += amount;
                        rowTotal += amount;
                    });
                    const apiTotal = Number(s.row_total ?? 0);
                    merged[key].Total += apiTotal > 0 ? apiTotal : rowTotal;
                });

                // Urut: tahun DESC, Nama Post ASC, Periode ASC, Nama Tagihan ASC
                return Object.values(merged)
                    .sort((a, b) => {
                        const thnCmp = String(b.Thn).localeCompare(String(a.Thn), 'id', { numeric: true });
                        if (thnCmp !== 0) return thnCmp;
                        const postCmp = String(a["Nama Post"]).localeCompare(String(b["Nama Post"]), 'id', { sensitivity: 'base' });
                        if (postCmp !== 0) return postCmp;
                        const perCmp = String(a._periodeSort).localeCompare(String(b._periodeSort), 'id', { numeric: true });
                        if (perCmp !== 0) return perCmp;
                        return String(a["Nama Tagihan"]).localeCompare(String(b["Nama Tagihan"]), 'id', { sensitivity: 'base' });
                    })
                    .map((row) => {
                        const ordered = {
                            Thn: row.Thn,
                            Kode: row.Kode,
                            "Nama Post": row["Nama Post"],
                            "Nama Tagihan": row["Nama Tagihan"],
                            Periode: row.Periode,
                        };
                        kelasLabels.forEach(({ label }) => {
                            ordered[label] = row[label] ?? 0;
                        });
                        ordered.Total = row.Total ?? 0;
                        return ordered;
                    });
            }

            function parseDDMMYYYY(str) {
                if (!str) return null;
                const cleaned = String(str).trim();
                const [dd, mm, yyyy] = cleaned.split("-").map(Number);
                if (!dd || !mm || !yyyy) return null;

                return new Date(yyyy, mm - 1, dd, 12);
            }

            async function exportExcel(groupedData, params, kelas = []) {
                const rows = groupedData;
                if (!rows.length) return;

                const invalidValues = [null, '', 'undefined', 'all'];
                let kelasVal = params.get('filter[kelas]') ?? null;
                if (invalidValues.includes(kelasVal)) {
                  kelasVal = 'Semua';
                }

                let thnAkaVal = params.get('filter[tahun_akademik]') ?? params.get('filter[angkatan]') ?? null;
                if (invalidValues.includes(thnAkaVal)) {
                  thnAkaVal = 'Semua';
                }

                let unitVal = params.get('filter[unit]') ?? null;
                if (invalidValues.includes(unitVal)) {
                  unitVal = 'Semua';
                }

                let tanggalTransaksi = params.get('filter[tanggal-transaksi]') ?? '';
                // Form pakai "DD-MM-YYYY ~ DD-MM-YYYY"
                const tanggalRange = String(tanggalTransaksi).includes('~')
                    ? String(tanggalTransaksi).split(/\s*~\s*/)
                    : String(tanggalTransaksi).split(/\s+-\s+/);

                const wbTitle = "REKAP PENERIMAAN"
                const wb = new ExcelJS.Workbook();
                const ws = wb.addWorksheet(wbTitle);

                const header = Object.keys(rows[0]);

                ws.insertRow(1, [wbTitle]);
                ws.insertRow(2, ["Unit, Kelas", (unitVal !== 'Semua' ? unitVal + ' / ' : '') + String(kelasVal).replace(/~/g, " - ")]);
                ws.insertRow(3, ["Tahun Akademik", thnAkaVal]);
                ws.insertRow(4, ["Dari", parseDDMMYYYY((tanggalRange[0] || '').trim())]);
                ws.insertRow(5, ["Hingga", parseDDMMYYYY((tanggalRange[1] || tanggalRange[0] || '').trim())]);

                [4, 5].forEach(rowNumber => {
                    const cell = ws.getRow(rowNumber).getCell(2);

                    cell.numFmt = "dddd, dd mmmm yyyy";
                });

                const boldRows = [1, 2, 3, 4, 5];

                boldRows.forEach(rowNumber => {
                    const row = ws.getRow(rowNumber);

                    row.eachCell({ includeEmpty: true }, cell => {
                        cell.font = { bold: true };
                    });

                    row.commit();
                });

                ws.insertRow(7, []);

                const headerRowNumber = 8;

                ws.getColumn(1).width = 14;
                ws.getColumn(2).width = 12;
                ws.getColumn(3).width = 28;
                ws.getColumn(4).width = 32;
                ws.getColumn(5).width = 18;

                const headerRow = ws.insertRow(headerRowNumber, header);

                headerRow.eachCell({ includeEmpty: true }, (cell, colNumber) => {
                    cell.font = { bold: true };
                    cell.alignment = { horizontal: "center", vertical: "middle" };
                    cell.border = fullBorder();

                    if (colNumber <= 5) return;
                    const headerText = String(cell.value || "");
                    let width = Math.max(14, headerText.length + 4);
                    ws.getColumn(colNumber).width = width;
                });

                // Tulis data per grup tahun akademik (DESC), sisip header grup
                let lastThn = null;
                rows.forEach(r => {
                    const thn = String(r.Thn || '').trim();
                    if (thn !== lastThn) {
                        lastThn = thn;
                        const sectionVals = header.map((_, idx) => idx === 0 ? `Tahun Akademik: ${thn || '-'}` : '');
                        const sectionRow = ws.addRow(sectionVals);
                        try {
                            ws.mergeCells(sectionRow.number, 1, sectionRow.number, header.length);
                        } catch (e) { /* ignore merge issues */ }
                        sectionRow.getCell(1).font = { bold: true };
                        sectionRow.getCell(1).fill = {
                            type: 'pattern',
                            pattern: 'solid',
                            fgColor: { argb: 'FFE7E6E6' },
                        };
                        sectionRow.eachCell({ includeEmpty: true }, (cell) => {
                            cell.border = fullBorder();
                            cell.font = { bold: true };
                        });
                    }

                    const row = ws.addRow(header.map((h) => r[h]));
                    row.eachCell({ includeEmpty: true }, cell => {
                        if (typeof cell.value === "number") {
                            cell.numFmt = '"Rp "#,##0;\\("Rp "#,##0\\)';
                        }
                        cell.border = fullBorder();
                    });
                });

                // Grand total dihitung dari rows (sudah di-merge), bukan formula
                const textCols = new Set(['Thn', 'Kode', 'Nama Post', 'Nama Tagihan', 'Periode']);
                const grand = {};
                header.forEach((h) => {
                    if (textCols.has(h)) return;
                    grand[h] = rows.reduce((sum, r) => sum + (Number(r[h]) || 0), 0);
                });

                const totalValues = header.map((h, idx) => {
                    if (idx === 0) return 'GRAND TOTAL';
                    if (textCols.has(h)) return '';
                    return grand[h] ?? 0;
                });
                const totalRow = ws.addRow(totalValues);
                totalRow.eachCell({ includeEmpty: true }, (cell, colNumber) => {
                    cell.font = { bold: true };
                    cell.border = fullBorder();
                    if (typeof cell.value === 'number') {
                        cell.numFmt = '"Rp "#,##0;\\("Rp "#,##0\\)';
                    }
                });

                const buffer = await wb.xlsx.writeBuffer();
                const blob = new Blob([buffer], {
                    type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                });

                const fileName = wbTitle + " - " + String(kelasVal).replace(/~/g, " - ") + ".xlsx";
                const meta = {
                    unitKelas: (unitVal !== 'Semua' ? unitVal + ' / ' : '') + String(kelasVal).replace(/~/g, " - "),
                    thnAka: thnAkaVal,
                    dari: (tanggalRange[0] || '').trim(),
                    hingga: (tanggalRange[1] || tanggalRange[0] || '').trim(),
                };

                return openRekapPreview({
                    title: wbTitle,
                    meta,
                    header,
                    rows,
                    grand,
                    textCols,
                    fileName,
                    blob,
                });
            }

            function formatRpPreview(n) {
                const num = Number(n) || 0;
                return 'Rp ' + num.toLocaleString('id-ID');
            }

            function openRekapPreview({ title, meta, header, rows, grand, textCols, fileName, blob }) {
                const blobUrl = URL.createObjectURL(blob);
                const esc = (v) => String(v ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                let bodyRows = '';
                let lastThn = null;
                rows.forEach((r) => {
                    const thn = String(r.Thn || '').trim();
                    if (thn !== lastThn) {
                        lastThn = thn;
                        bodyRows += `<tr class="section"><td colspan="${header.length}">Tahun Akademik: ${esc(thn || '-')}</td></tr>`;
                    }
                    bodyRows += '<tr>' + header.map((h) => {
                        const val = r[h];
                        if (textCols.has(h)) {
                            return `<td>${esc(val)}</td>`;
                        }
                        return `<td class="num">${formatRpPreview(val)}</td>`;
                    }).join('') + '</tr>';
                });

                const grandCells = header.map((h, idx) => {
                    if (idx === 0) return '<td><strong>GRAND TOTAL</strong></td>';
                    if (textCols.has(h)) return '<td></td>';
                    return `<td class="num"><strong>${formatRpPreview(grand[h] ?? 0)}</strong></td>`;
                }).join('');

                const thead = header.map((h) => `<th>${esc(h)}</th>`).join('');
                const html = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>${esc(title)} — Preview</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; margin: 16px; color: #222; }
  .toolbar { position: sticky; top: 0; background: #fff; padding: 10px 0 14px; border-bottom: 1px solid #ddd; margin-bottom: 14px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; z-index: 2; }
  .toolbar button { background: #2f6fed; color: #fff; border: 0; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-weight: 600; }
  .toolbar button:hover { background: #1f57c8; }
  .toolbar .hint { color: #666; font-size: 13px; }
  h1 { font-size: 18px; margin: 0 0 8px; }
  .meta { font-size: 13px; margin-bottom: 12px; line-height: 1.5; }
  .wrap { overflow: auto; max-width: 100%; }
  table { border-collapse: collapse; font-size: 12px; min-width: 100%; }
  th, td { border: 1px solid #bbb; padding: 4px 6px; white-space: nowrap; }
  th { background: #ededed; text-align: center; }
  td.num { text-align: right; font-variant-numeric: tabular-nums; }
  tr.section td { background: #e7e6e6; font-weight: 700; }
  tr.total td { background: #f7f7f7; }
</style>
</head>
<body>
  <div class="toolbar">
    <button type="button" id="btn-download">Download Excel</button>
    <span class="hint">Preview dulu — unduh jika sudah sesuai.</span>
  </div>
  <h1>${esc(title)}</h1>
  <div class="meta">
    <div><strong>Unit / Kelas:</strong> ${esc(meta.unitKelas)}</div>
    <div><strong>Tahun Akademik:</strong> ${esc(meta.thnAka)}</div>
    <div><strong>Dari:</strong> ${esc(meta.dari)} &nbsp; <strong>Hingga:</strong> ${esc(meta.hingga)}</div>
  </div>
  <div class="wrap">
    <table>
      <thead><tr>${thead}</tr></thead>
      <tbody>
        ${bodyRows}
        <tr class="total">${grandCells}</tr>
      </tbody>
    </table>
  </div>
  <script>
    document.getElementById('btn-download').addEventListener('click', function () {
      var a = document.createElement('a');
      a.href = ${JSON.stringify(blobUrl)};
      a.download = ${JSON.stringify(fileName)};
      document.body.appendChild(a);
      a.click();
      a.remove();
    });
  <\/script>
</body>
</html>`;

                const previewWin = window.open('', '_blank');
                if (!previewWin) {
                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = fileName;
                    a.click();
                    return false;
                }
                previewWin.document.open();
                previewWin.document.write(html);
                previewWin.document.close();
                return true;
            }

            function fullBorder() {
              return {
                top: { style: "thin" },
                left: { style: "thin" },
                bottom: { style: "thin" },
                right: { style: "thin" }
              };
            }

            $(document).on('click', '.btn-print-rekap', async function (e) {
                loadingAlert(`Membuat Rekap ... <br> Proses ini membutuhkan waktu beberapa saat<br><hr>
                    <p><span class="badge badge-dot bg-danger me-1"></span> Pastikan browser anda tidak memblokir <i>POP-UP</i>! </p>
                `);
                let data = $(`#${dtOptions.formId}`).serialize();
                let params;
                params = new URLSearchParams(data);

                if (params) {
                    let url = '{{route('admin.rekap-penerimaan.get-data-rekap')}}';
                    const form = new FormData(document.getElementById('rekapForm'));
                    const params = new URLSearchParams();
                    for (const [key, value] of form.entries()) {
                        params.append(key, value);
                    }
                    const fullUrl = `${url}?${params.toString()}`;
                    const request = new Request(
                        fullUrl, {
                            method: "GET",
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': "application/json"
                            }
                        });

                    try {
                        const response = await fetch(request);

                        if (!response.ok) {
                            const status = response.status;
                            const contentType = response.headers.get('content-type');
                            let message = `Request failed with status ${status}`;
                            if (contentType && contentType.includes('application/json')) {
                                const errorData = await response.json();
                                message = errorData.message || message;
                            } else {
                                const errorText = await response.text();
                                message = errorText || message;
                            }

                            const error = new Error(message);
                            error.status = status;
                            throw error;
                        }

                        const result = await response.json();
                        let tableRow = generateTableRow(result.data, result.kelas)
                        const opened = await exportExcel(tableRow, params, result.kelas)

                        if (opened === false) {
                            successAlert('Sukses, file Excel telah diunduh.<br><small>Izinkan pop-up agar preview terbuka di tab baru.</small>');
                        } else {
                            successAlert('Sukses, preview rekap dibuka di tab baru.<br><small>Cek dulu, lalu klik <b>Download Excel</b> jika sudah sesuai.</small>');
                        }
                    } catch (error) {
                        if (error.status === 422) {
                            const errors = error.error || error.errors;
                            errorAlert(error.message);
                            if (errors) {
                                processErrors(errors)
                            }
                        } else {
                            const errorMessages = {
                                401: 'Permintaan gagal diproses. Silakan coba lagi.',
                                403: 'Anda tidak memiliki izin untuk mengakses halaman ini ??',
                                404: 'Halaman yang dituju tidak ditemukan ??',
                                405: 'Metode tidak valid ?? <br>silahkan muat ulang halaman dan coba lagi!',
                                419: 'Permintaan gagal diproses. Silakan coba lagi.',
                                429: 'Terlalu banyak permintaan akses <br>silahkan tunggu beberapa saat ??',
                            };
                            errorAlert(errorMessages[error.status] || "Terjadi kesalahan, silahkan coba memuat ulang halaman");
                        }
                    }
                } else {
                    warningAlert('Silahkan pilih salah satu kelas terlebih dahulu!')
                }
            });

            @if(!empty($unitScope))
            const unitScope = @json($unitScope);
            const $unitSelect = $("[name='filter[unit]']");
            if ($unitSelect.length && unitScope) {
                $unitSelect.val(unitScope).trigger('change');
                $unitSelect.find('option').each(function () {
                    if (String($(this).val()) !== String(unitScope)) { $(this).remove(); }
                });
            }
            @endif
        });

    </script>

    {!! ($modalLink??'') !!}
@endsection
