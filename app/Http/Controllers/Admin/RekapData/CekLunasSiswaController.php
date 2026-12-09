<?php

namespace App\Http\Controllers\Admin\RekapData;

use App\Http\Controllers\Controller;
use App\Models\mst_kelas;
use App\Models\mst_tagihan;
use App\Models\mst_thn_aka;
use App\Models\scctbill;
use App\Models\scctcust;
use App\Support\UnitScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CekLunasSiswaController extends Controller
{
    private string $title = "Rekap Data";
    private string $mainTitle = "Cek Lunas Siswa";
    private ?string $unitScope = null;

    /** Batas baris PDF agar DomPDF tidak timeout/OOM */
    private const CETAK_MAX_ROWS = 1500;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->unitScope = UnitScope::current();
            return $next($request);
        });
    }

    public function index()
    {
        $data["title"] = $this->title;
        $data["mainTitle"] = $this->mainTitle;
        $data["columnsUrl"] = route("admin.rekap-data.cek-lunas-siswa.get-column");
        $data["datasUrl"] = route("admin.rekap-data.cek-lunas-siswa.get-data");
        $data["thn_aka"] = mst_thn_aka::select(["thn_aka"])
            ->whereNotNull("thn_aka")
            ->distinct()
            ->orderBy("thn_aka", "desc")
            ->get();
        $data["kelas"] = UnitScope::kelasOptions($this->unitScope);
        $data["tagihan"] = mst_tagihan::orderBy("urut", "asc")->get();
        $data["unitScope"] = $this->unitScope;

        return view("admin.rekap_data.cek_lunas_siswa.index", $data);
    }

    public function getColumn()
    {
        return [
            ["data" => null, "name" => "no", "className" => "text-center", "columnType" => "row", "exportable" => true],
            ["data" => "BTA", "name" => "Thn Akademik", "searchable" => true, "orderable" => true, "exportable" => true],
            ["data" => "nmcust", "name" => "Nama Siswa", "searchable" => true, "orderable" => true, "exportable" => true],
            ["data" => "BILLNM", "name" => "Nama Tagihan", "searchable" => true, "orderable" => true, "exportable" => true],
            [
                "data" => "status",
                "name" => "Status",
                "searchable" => false,
                "orderable" => false,
                "exportable" => true,
                "columnType" => "boolean",
                "trueVal" => "LUNAS",
                "falseVal" => "BELUM LUNAS",
            ],
            ["data" => "kelas_display", "name" => "Kelas", "searchable" => true, "orderable" => false, "exportable" => true],
            ["data" => "CODE02", "name" => "Unit", "searchable" => true, "orderable" => true, "exportable" => true],
        ];
    }

    public function getData(Request $request)
    {
        $draw = (int) $request->get("draw");
        $start = (int) $request->get("start", 0);
        $length = $request->get("length", 10);
        $searchValue = $request->input("search.value", "") ?? "";

        $baseQuery = $this->buildFilteredQuery($request, $searchValue);

        $totalRecords = (clone $baseQuery)->count("scctbill.AA");

        $rowsQuery = (clone $baseQuery)
            ->select($this->rowSelect())
            ->orderBy("scctcust.nocust", "asc")
            ->orderBy("scctbill.BTA", "desc")
            ->orderBy("scctbill.BILLNM", "asc")
            ->orderBy("scctbill.AA", "asc");

        if ($length !== "poll") {
            $rowsQuery->skip($start)->take((int) $length);
        }

        $records = $rowsQuery->get()->map(fn ($item) => $this->mapRow($item))->values();

        return response()->json([
            "draw" => $draw,
            "recordsTotal" => $totalRecords,
            "recordsFiltered" => $totalRecords,
            "data" => $records,
        ]);
    }

    public function cetakKartuSiswa(Request $request)
    {
        @set_time_limit(120);
        @ini_set("memory_limit", "256M");

        $custid = $request->get("custid");
        if (!$custid) {
            return response()->json(["message" => "Silakan pilih siswa terlebih dahulu"], 422);
        }

        $siswaQuery = scctcust::query()->where("CUSTID", $custid);
        UnitScope::apply($siswaQuery, $this->unitScope, "CODE01");
        $siswa = $siswaQuery->first();
        if (!$siswa) {
            return response()->json(["message" => "Siswa tidak ditemukan"], 422);
        }

        // Ambil tagihan langsung by CUSTID (lebih andal daripada lewat filter form)
        $billQuery = scctbill::query()
            ->where("CUSTID", $siswa->CUSTID)
            ->where("FSTSBolehBayar", 1);

        $filterInput = (array) $request->input("filter", []);
        $namaTagihan = $filterInput["nama_tagihan"] ?? null;
        if ($namaTagihan !== null && $namaTagihan !== "" && strtolower((string) $namaTagihan) !== "all") {
            $billQuery->where("BILLNM", $namaTagihan);
        }
        $tahun = $filterInput["tahun_pelajaran"] ?? null;
        if ($tahun !== null && $tahun !== "" && strtolower((string) $tahun) !== "all") {
            $normalized = str_replace([" ", "-"], ["", "/"], trim((string) $tahun));
            $billQuery->whereRaw(
                'REPLACE(REPLACE(TRIM(BTA), " ", ""), "-", "/") = ?',
                [$normalized]
            );
        }

        $tagihans = $billQuery
            ->orderBy("BILLAC", "asc")
            ->orderBy("BILLNM", "asc")
            ->limit(500)
            ->get(["BTA", "BILLNM", "BILLAC", "BILLAM", "PAIDDT", "PAIDST"])
            ->map(function ($item) {
                return [
                    "BTA" => $item->BTA,
                    "BILLNM" => $item->BILLNM,
                    "BILLAC" => $item->BILLAC !== null && $item->BILLAC !== ""
                        ? (string) $item->BILLAC
                        : "-",
                    "BILLAM" => (float) ($item->BILLAM ?? 0),
                    "PAIDDT" => $item->PAIDDT,
                    "PAIDST" => (int) ($item->PAIDST ?? 0),
                ];
            })
            ->values()
            ->all();

        if (empty($tagihans)) {
            return response()->json(["message" => "Tagihan tidak ditemukan untuk siswa ini"], 422);
        }

        try {
            $unit = $siswa->CODE01 ?? $siswa->CODE02 ?? null;
            $nis = $siswa->nocust ?: ($siswa->NOCUST ?? null);
            $noDaft = $siswa->NUM2ND ?? null;
            $nova = ($nis && $nis !== "-")
                ? scctcust::showVA($nis, $unit)
                : (($noDaft && $noDaft !== "-") ? scctcust::showVA($noDaft, $unit) : "");

            $pdf = Pdf::loadView("cetak.kartu-siswa", [
                "tagihans" => $tagihans,
                "siswa" => $siswa,
                "nova" => $nova,
            ])->setPaper("a4", "portrait");

            $filename = "kartu-siswa-" . ($nis ?: $siswa->CUSTID) . ".pdf";

            // inline = preview di browser, bukan auto-download
            return $pdf->stream($filename);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                "message" => "Gagal membuat kartu siswa: " . $e->getMessage(),
                "error" => $e->getMessage(),
            ], 422);
        }
    }

    public function cetakPelaporan(Request $request)
    {
        @set_time_limit(180);
        @ini_set("memory_limit", "512M");

        try {
            $filterInput = (array) $request->input("filter", []);
            $hasUsefulFilter = false;
            foreach (["kelas", "nama_tagihan", "tahun_pelajaran", "nis", "nama", "thn_aka"] as $key) {
                $val = $filterInput[$key] ?? null;
                if ($val !== null && $val !== "" && !(is_string($val) && strtolower($val) === "all")) {
                    $hasUsefulFilter = true;
                    break;
                }
            }
            if (!$hasUsefulFilter) {
                return response()->json([
                    "message" => "Pilih minimal satu filter (kelas / nama tagihan / tahun / NIS) sebelum cetak.",
                ], 422);
            }

            // Satu query (limit+1) — hindari COUNT mahal
            $rows = $this->fetchRows($request, "", self::CETAK_MAX_ROWS + 1);

            if (count($rows) === 0) {
                return response()->json([
                    "message" => "Tidak ada data untuk dicetak. Periksa filter terlebih dahulu.",
                ], 422);
            }

            if (count($rows) > self::CETAK_MAX_ROWS) {
                return response()->json([
                    "message" => "Data terlalu banyak (lebih dari "
                        . self::CETAK_MAX_ROWS
                        . " baris). Maksimal cetak "
                        . self::CETAK_MAX_ROWS
                        . " baris.<br>Persempit filter (nama tagihan / tahun) lalu coba lagi.",
                ], 422);
            }

            // Bersihkan karakter yang sering bikin DomPDF gagal
            $rows = array_map(function (array $row) {
                foreach (["BTA", "nocust", "nmcust", "BILLNM", "kelas_display", "CODE02"] as $field) {
                    if (!isset($row[$field]) || !is_string($row[$field])) {
                        continue;
                    }
                    $row[$field] = $this->sanitizePdfText($row[$field]);
                }
                return $row;
            }, $rows);

            $pdf = Pdf::loadView("pdf.cek_lunas_siswa.laporan", [
                "rows" => $rows,
                "filter" => $filterInput,
            ])->setPaper("a4", "landscape");

            // inline = preview di browser, bukan auto-download
            return $pdf->stream("cek-lunas-siswa.pdf");
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                "message" => "Gagal mencetak laporan: " . $e->getMessage(),
                "error" => $e->getMessage(),
            ], 422);
        }
    }

    private function sanitizePdfText(string $value): string
    {
        $value = str_replace("\0", "", $value);
        if (!mb_check_encoding($value, "UTF-8")) {
            $value = mb_convert_encoding($value, "UTF-8", "UTF-8, ISO-8859-1, Windows-1252");
        }
        // Hapus control chars non-printable (kecuali tab/newline)
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;
    }

    private function buildFilteredQuery(Request $request, string $searchValue)
    {
        $filterInput = (array) $request->input("filter", []);

        $query = scctbill::query()
            ->leftJoin("scctcust", "scctcust.CUSTID", "=", "scctbill.CUSTID")
            ->where("scctbill.FSTSBolehBayar", 1)
            ->where(function ($q) use ($filterInput) {
                $this->applyFilters($q, $filterInput);
            });

        if (!blank($searchValue)) {
            $sanitized = str_replace(["\\", "%", "_"], ["\\\\", "\\%", "\\_"], $searchValue);
            $query->where(function ($q2) use ($sanitized) {
                $q2->where("scctcust.nmcust", "like", "%{$sanitized}%")
                    ->orWhere("scctcust.nocust", "like", "%{$sanitized}%");
            });
        }

        UnitScope::apply($query, $this->unitScope);

        return $query;
    }

    private function applyFilters($query, array $filterInput): void
    {
        foreach ($filterInput as $key => $val) {
            if ($val === null || $val === "" || (is_string($val) && strtolower($val) === "all")) {
                continue;
            }

            switch ($key) {
                case "tahun_pelajaran":
                    $normalized = str_replace([" ", "-"], ["", "/"], trim((string) $val));
                    $query->whereRaw(
                        'REPLACE(REPLACE(TRIM(scctbill.BTA), " ", ""), "-", "/") = ?',
                        [$normalized]
                    );
                    break;
                case "thn_aka":
                    $normalized = str_replace([" ", "-"], ["", "/"], trim((string) $val));
                    $query->whereRaw(
                        'REPLACE(REPLACE(TRIM(scctcust.DESC04), " ", ""), "-", "/") = ?',
                        [$normalized]
                    );
                    break;
                case "nama_tagihan":
                    $query->where("scctbill.BILLNM", $val);
                    break;
                case "kelas":
                    $this->applyKelasFilter($query, trim((string) $val));
                    break;
                case "nis":
                    $query->where("scctcust.nocust", "like", "%{$val}%");
                    break;
                case "nama":
                    $query->where("scctcust.nmcust", "like", "%{$val}%");
                    break;
            }
        }
    }

    private function applyKelasFilter($query, string $raw): void
    {
        if ($raw === "") {
            return;
        }

        // Nilai select = mst_kelas.id
        $kelas = mst_kelas::query()->where("id", $raw)->first();
        if (!$kelas) {
            return;
        }

        $unit = trim((string) ($kelas->unit ?? ""));
        $jenjang = trim((string) ($kelas->jenjang ?? ""));
        $rombel = trim((string) ($kelas->kelas ?? ""));

        if ($unit !== "") {
            $query->where(function ($q) use ($unit) {
                $q->whereRaw("UPPER(TRIM(scctcust.CODE02)) = ?", [strtoupper($unit)])
                    ->orWhereRaw("TRIM(CAST(scctcust.CODE01 AS CHAR)) = ?", [$unit]);
            });
        }
        if ($jenjang !== "") {
            $query->whereRaw("UPPER(TRIM(scctcust.DESC02)) = ?", [strtoupper($jenjang)]);
        }
        if ($rombel !== "") {
            $query->whereRaw("UPPER(TRIM(scctcust.DESC03)) = ?", [strtoupper($rombel)]);
        }
    }

    private function rowSelect(): array
    {
        return [
            "scctbill.AA",
            "scctbill.CUSTID",
            "scctbill.BILLNM",
            "scctbill.BTA",
            "scctbill.PAIDST",
            "scctbill.BILLCD",
            "scctcust.nocust",
            "scctcust.nmcust",
            "scctcust.CODE02",
            "scctcust.DESC02",
            "scctcust.DESC03",
        ];
    }

    private function mapRow($item): array
    {
        return [
            "AA" => $item->AA,
            "CUSTID" => $item->CUSTID,
            "BTA" => $item->BTA,
            "nocust" => $item->nocust,
            "nmcust" => $item->nmcust,
            "BILLNM" => $item->BILLNM,
            "BILLCD" => $item->BILLCD,
            "status" => (int) $item->PAIDST === 1,
            "CODE02" => $item->CODE02,
            "kelas_display" => trim(($item->DESC02 ?? "") . " " . ($item->DESC03 ?? "")),
        ];
    }

    private function fetchRows(Request $request, string $searchValue, ?int $limit): array
    {
        $query = $this->buildFilteredQuery($request, $searchValue)
            ->select($this->rowSelect())
            ->orderBy("scctcust.nocust", "asc")
            ->orderBy("scctbill.BTA", "desc")
            ->orderBy("scctbill.BILLNM", "asc")
            ->orderBy("scctbill.AA", "asc");

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(fn ($item) => $this->mapRow($item))->values()->all();
    }
}
