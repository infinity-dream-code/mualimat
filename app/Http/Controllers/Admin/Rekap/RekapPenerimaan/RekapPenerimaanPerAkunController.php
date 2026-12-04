<?php

namespace App\Http\Controllers\Admin\Rekap\RekapPenerimaan;

use App\Http\Controllers\Controller;
use App\Models\MetodeBayar;
use App\Models\mst_kelas;
use App\Models\mst_sekolah;
use App\Models\mst_tagihan;
use App\Models\mst_thn_aka;
use App\Models\scctbill;
use App\Models\scctcust;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RekapPenerimaanPerAkunController extends Controller
{
    private string $title;
    private string $datasUrl;
    private string $columnsUrl;
    private string $mainTitle;
    private ?string $unitScope = null;

    public function __construct()
    {
        $this->title = "Rekap Data";
        $this->mainTitle = "Rekap Penerimaan";
        $this->datasUrl = route("admin.rekap-penerimaan.get-data");
        $this->columnsUrl = route("admin.rekap-penerimaan.get-column");

        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->unitScope = Auth::user()->unit;
            }

            return $next($request);
        });
    }

    public function index()
    {
        $data["title"] = $this->title;
        $data["mainTitle"] = $this->mainTitle;
        $data["columnsUrl"] = $this->columnsUrl;
        $data["datasUrl"] = $this->datasUrl;
        $data["post"] = mst_tagihan::select(["tagihan"])->get();
        $data["thn_aka"] = mst_thn_aka::select(["thn_aka"])
            ->where("thn_aka", "!=", null)
            ->orderBy("thn_aka", "desc")
            ->get();
        $data["metode_bayar"] = MetodeBayar::attributes();
        $data["kelas"] = mst_kelas::query()
            ->when($this->unitScope, function ($q) {
                $desc = mst_sekolah::query()
                    ->whereRaw('TRIM(CODE01) = ?', [$this->unitScope])
                    ->value('DESC01');
                $q->where(function ($inner) use ($desc) {
                    $inner->whereRaw('TRIM(unit) = ?', [$this->unitScope]);
                    if ($desc) {
                        $inner->orWhereRaw('UPPER(TRIM(unit)) = ?', [strtoupper(trim((string) $desc))]);
                    }
                });
            })
            ->get();
        $data['unit'] = mst_sekolah::query()
            ->when($this->unitScope, fn ($q) => $q->whereRaw('TRIM(CODE01) = ?', [$this->unitScope]))
            ->get();
        $data['unitScope'] = $this->unitScope;

        return view("admin.rekap_penerimaan.index", $data);
    }

    public function getColumn()
    {
        return [
            ["data" => "AA", "name" => "no", "columnType" => "row"],
            [
                "data" => "BTA",
                "name" => "Tahun Pelajaran",
                "searchable" => true,
                "orderable" => true,
                "exportable" => true,
            ],
            [
                "data" => "nocust",
                "name" => "NIS",
                "searchable" => true,
                "orderable" => true,
                "exportable" => true,
            ],
            [
                "data" => "nmcust",
                "name" => "NAMA",
                "searchable" => true,
                "orderable" => true,
                "exportable" => true,
            ],
            [
                "data" => "BILLNM",
                "name" => "Nama Tagihan",
                "searchable" => true,
                "orderable" => true,
                "exportable" => true,
                "duplicate" => false,
            ],
            [
                "data" => "list_nama_akun",
                "name" => "Nama Post",
                "columnType" => "array",
                "keyLabel" => false,
                "searchable" => false,
                "orderable" => false,
                "exportable" => true,
                "duplicate" => false,
            ],
            [
                "data" => "BILLAM",
                "name" => "Tagihan",
                "searchable" => true,
                "orderable" => true,
                "columnType" => "currency",
                "classname" => "text-end",
                "exportable" => true,
            ],
            [
                "data" => "FIDBANK",
                "name" => "Metode",
                "columnType" => "custom_code_tagihan",
                "searchable" => true,
                "orderable" => true,
                "exportable" => true,
            ],
            [
                "data" => "PAIDDT",
                "name" => "Tanggal Bayar",
                "columnType" => "timestamp",
                "searchable" => true,
                "orderable" => true,
                "exportable" => true,
            ],
        ];
    }

    private function applyUnitScope($query): void
    {
        if (!$this->unitScope) {
            return;
        }

        $query->whereRaw('TRIM(CAST(scctcust.CODE01 AS CHAR)) = ?', [$this->unitScope]);
    }

    public function getTotals(Request $request)
    {
        $query = $this->buildRekapPenerimaanPerAkunFilteredQuery($request);
        $totalTagihan = 0.0;
        if ($query) {
            $filteredBills = (clone $query)
                ->reorder()
                ->select("scctbill.CUSTID", "scctbill.BILLCD")
                ->distinct();
            $totalTagihan = (float) (DB::connection("DATA_MYSQL")
                ->table("scctbill_detail as d")
                ->joinSub($filteredBills, "bills", function ($join) {
                    $join->on("d.CUSTID", "=", "bills.CUSTID")
                        ->on("d.BILLCD", "=", "bills.BILLCD");
                })
                ->sum("d.BILLAM") ?? 0);
        }

        return response()->json([
            "totals" => [
                "tagihan" => [
                    "location" => 6,
                    "value" => $totalTagihan,
                    "columnType" => "currency",
                ],
            ],
        ]);
    }

    public function getData(Request $request)
    {
        $draw = $request->get("draw");
        $totalRecords = 0;
        $totalRecordswithFilter = 0;
        $records = [];
        $whereAny = ["scctcust.nmcust", "scctcust.nocust"];
        $searchValue = $request->get("search", [])["value"] ?? "";

        $query = $this->buildRekapPenerimaanPerAkunFilteredQuery($request);
        if ($query) {
            $start = $request->get("start");
            $rowperpage = $request->get("length");

            $columnIndex_arr = $request->get("order", []);
            $columnName_arr = $request->get("columns", []);
            $order_arr = $request->get("order", []);

            $columnName = "BILLAC";
            $columnSortOrder = "DESC";

            if (!empty($order_arr)) {
                $columnIndex = $columnIndex_arr[0]["column"] ?? null;
                if (
                    $columnIndex !== null &&
                    !empty($columnName_arr[$columnIndex]["data"]) &&
                    $columnName_arr[$columnIndex]["data"] !== "no"
                ) {
                    $columnName = $columnName_arr[$columnIndex]["data"];
                    $columnSortOrder = $order_arr[0]["dir"] ?? "desc";
                }
            }

            $select = array_unique(
                array_merge($whereAny, [
                    "scctbill.AA",
                    "scctbill.BILLCD",
                    "scctbill.BILLNM",
                    "scctbill.BILLAM",
                    "scctbill.PAIDST",
                    "scctbill.PAIDDT",
                    "scctbill.BTA",
                    "scctbill.CUSTID",
                    "scctbill.FIDBANK",
                    "scctbill.FUrutan",
                    "scctcust.CODE02",
                    "scctcust.DESC02",
                ]),
            );

            // Total records
            $totalRecordsQuery = scctbill::query()
                ->leftJoin("scctcust", "scctcust.CUSTID", "scctbill.CUSTID")
                ->where("scctbill.PAIDST", 1)
                ->where("scctbill.FSTSBolehBayar", 1)
                ->where("scctbill.PAIDDT", "!=", null);
            $this->applyUnitScope($totalRecordsQuery);
            $totalRecords = $totalRecordsQuery->count();

            $totalRecordswithFilter = (clone $query)->count();

            $rowperpage = $rowperpage == "poll" ? $totalRecords : $rowperpage;
            $records = (clone $query)
                ->when(!blank($searchValue), function ($query) use ($whereAny, $searchValue) {
                    $query->where(function ($q) use ($whereAny, $searchValue) {
                        $sanitizeSearch = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $searchValue);
                        foreach ($whereAny as $column) {
                            $q->orWhere($column, 'like', '%' . $sanitizeSearch . '%');
                        }
                    });
                })
                ->orderBy($columnName, $columnSortOrder)
                ->select($select)
                ->skip($start)
                ->take($rowperpage)
                ->get();

            $postMap = [];
            if ($records->isNotEmpty()) {
                $custIds = $records->pluck("CUSTID")->unique()->filter()->values()->all();
                $billCds = $records->pluck("BILLCD")->unique()->filter()->values()->all();
                if ($custIds !== [] && $billCds !== []) {
                    $postRows = DB::connection("DATA_MYSQL")
                        ->table("scctbill_detail")
                        ->leftJoin("u_akun", "u_akun.KodeAkun", "=", "scctbill_detail.KodePost")
                        ->whereIn("scctbill_detail.CUSTID", $custIds)
                        ->whereIn("scctbill_detail.BILLCD", $billCds)
                        ->whereNotNull("u_akun.NamaAkun")
                        ->whereRaw("TRIM(u_akun.NamaAkun) <> ''")
                        ->select([
                            "scctbill_detail.CUSTID",
                            "scctbill_detail.BILLCD",
                            DB::raw("GROUP_CONCAT(DISTINCT TRIM(u_akun.NamaAkun) ORDER BY u_akun.NamaAkun SEPARATOR ', ') as list_nama_akun"),
                        ])
                        ->groupBy("scctbill_detail.CUSTID", "scctbill_detail.BILLCD")
                        ->get();

                    foreach ($postRows as $pr) {
                        $postMap[$pr->CUSTID . "|" . $pr->BILLCD] = $pr->list_nama_akun;
                    }
                }
            }

            $records = $records->map(function ($item, $index) use ($request, $postMap) {
                $item->NOVA = match (strtolower((string) ($item->CODE02 ?? ""))) {
                    "mts" => scctcust::showVAMTS($item->nocust),
                    "ma" => scctcust::showVAMA($item->nocust),
                    default => "",
                };

                $item->item_id = $item["AA"];
                $rawPost = $postMap[($item->CUSTID ?? "") . "|" . ($item->BILLCD ?? "")] ?? "";
                $item->list_nama_akun = $rawPost !== ""
                    ? array_values(array_filter(array_map("trim", explode(",", (string) $rawPost))))
                    : "-";
                $item->BILLNM = trim((string) ($item->BILLNM ?? "")) ?: "-";

                return $item;
            });

            $records->toArray();
        }

        $response = [
            "draw" => intval($draw),
            "recordsTotal" => $totalRecords ?? 0,
            "recordsFiltered" => $totalRecordswithFilter ?? 0,
            "data" => $records ?? [],
        ];
        return response()->json($response);
    }

    private function buildRekapPenerimaanPerAkunFilteredQuery(Request $request)
    {
        $tanggal = $request->input("filter.tanggal-transaksi");
        if (
            $tanggal === null ||
            !preg_match('/^\d{2}-\d{2}-\d{4} [-\/~] \d{2}-\d{2}-\d{4}$/', (string) $tanggal)
        ) {
            return null;
        }

        $search_arr = $request->get("search", []);
        $searchValue = $search_arr["value"] ?? "";

        $filters = [];
        $filterQuery = null;

        $filter = $request->input("filter");
        if ($filter) {
            foreach ($filter as $key => $val) {
                if (
                    is_array($val) ||
                    (strtolower($val) != "all" &&
                        $val !== null &&
                        $val !== "")
                ) {
                    $colName = match ($key) {
                        "dari_tanggal",
                        "sampai_tanggal"
                        => "scctbill.FTGLTagihan",
                        "tanggal-transaksi" => "scctbill.PAIDDT",
                        "tahun_akademik" => "scctbill.BTA",
                        "post" => "scctbill.BILLNM",
                        "unit" => "scctcust.CODE01",
                        "kelas" => "scctcust.DESC02",
                        "siswa" => "scctcust.nmcust",
                        "custid" => "scctbill.CUSTID",
                        "metode_bayar" => "scctbill.FIDBANK",
                        default => null,
                    };
                    switch ($key) {
                        case "tanggal-transaksi":
                            if (
                                preg_match(
                                    '/^\d{2}-\d{2}-\d{4} [-\/~] \d{2}-\d{2}-\d{4}$/',
                                    $val,
                                )
                            ) {
                                $val = preg_replace("/[-\/~]/", "-", $val);

                                [$startDate, $endDate] = explode(" - ", $val);
                                $startDate = \Illuminate\Support\Carbon::createFromFormat(
                                    "d-m-Y",
                                    $startDate,
                                )->startOfDay();
                                $endDate = Carbon::createFromFormat(
                                    "d-m-Y",
                                    $endDate,
                                )->endOfDay();
                                if ($startDate && $endDate) {
                                    $colName &&
                                    ($filters[] = [
                                        $colName,
                                        $startDate,
                                        $endDate,
                                        "whereBetween",
                                    ]);
                                }
                            }
                            break;
                        case "metode_bayar":
                            if ($val === "NULL") {
                                $colName && ($filters[] = [$colName, "=", null]);
                            } else if ($val === "empty") {
                                $colName && ($filters[] = [$colName, "=", '']);
                            } else {
                                $colName && ($filters[] = [$colName, "like", "$val"]);
                            }
                            break;
                        case "kelas":
                            $val = explode("~", $val);
                            if (count($val) == 3) {
                                $filters[] = ["scctcust.CODE02", "=", $val[0]];
                                $filters[] = ["scctcust.DESC02", "=", $val[1]];
                                $filters[] = ["scctcust.DESC03", "=", $val[2]];
                            }
                            break;
                        case "post":
                            $array = array_filter($val, function ($value) {
                                return $value !== "all";
                            });
                            if (count($array) > 0) {
                                $colName &&
                                ($filters[] = [$colName, "in", $array]);
                            }
                            break;
                        case 'siswa':
                            $val = is_numeric($val) ? $val : "%" . $val . "%";
                            $colName = is_numeric($val)
                                ? "scctcust.nocust"
                                : $colName;
                            $colName && ($filters[] = [$colName, "like", $val]);
                            break;
                        default:
                            $colName && ($filters[] = [$colName, "=", $val]);
                            break;
                    }
                }
            }

            if (!empty($filters)) {
                $filterQuery = function ($query) use ($filters) {
                    foreach ($filters as $filter) {
                        switch (count($filter)) {
                            case 3:
                                $filter[1] === "in"
                                    ? $query->whereIn(
                                    $filter[0],
                                    $filter[2],
                                )
                                    : $query->where(
                                    $filter[0],
                                    $filter[1],
                                    $filter[2],
                                );
                                break;

                            case 4:
                                $filter[3] === "whereBetween"
                                    ? $query->whereBetween($filter[0], [
                                    $filter[1],
                                    $filter[2],
                                ])
                                    : $query->{$filter[3]}(
                                    $filter[0],
                                    $filter[1],
                                    $filter[2],
                                );
                                break;
                        }
                    }
                };
            }
        }

        $whereAny = ["scctcust.nmcust", "scctcust.nocust"];

        $query = scctbill::leftJoin(
            "scctcust",
            "scctcust.CUSTID",
            "scctbill.CUSTID",
        )
            ->where("scctbill.PAIDST", 1)
            ->where("scctbill.FSTSBolehBayar", 1)
            ->where("scctcust.STCUST", 1)
            ->where("scctbill.PAIDDT", "!=", null)
            ->whereAny($whereAny, "like", "%" . $searchValue . "%")
            ->where(function ($query) use ($filterQuery) {
                if ($filterQuery) {
                    $filterQuery($query);
                }
            })->orderByRaw("
                    CASE
                        WHEN scctbill.BILLNM LIKE '%JULI%' THEN 1
                        WHEN scctbill.BILLNM LIKE '%AGUSTUS%' THEN 2
                        WHEN scctbill.BILLNM LIKE '%SEPTEMBER%' THEN 3
                        WHEN scctbill.BILLNM LIKE '%OKTOBER%' THEN 4
                        WHEN scctbill.BILLNM LIKE '%NOVEMBER%' THEN 5
                        WHEN scctbill.BILLNM LIKE '%DESEMBER%' THEN 6
                        WHEN scctbill.BILLNM LIKE '%JANUARI%' THEN 7
                        WHEN scctbill.BILLNM LIKE '%FEBRUARI%' THEN 8
                        WHEN scctbill.BILLNM LIKE '%MARET%' THEN 9
                        WHEN scctbill.BILLNM LIKE '%APRIL%' THEN 10
                        WHEN scctbill.BILLNM LIKE '%MEI%' THEN 11
                        WHEN scctbill.BILLNM LIKE '%JUNI%' THEN 12
                        ELSE 999
                    END
                ");

        $this->applyUnitScope($query);

        return $query;
    }

    public function getRekapDataPenerimaan(Request $request)
    {
        if (
            !isset($request->filter["tanggal-transaksi"]) ||
            $request->filter["tanggal-transaksi"] == null ||
            !preg_match(
                '/^\d{2}-\d{2}-\d{4} [-\/~] \d{2}-\d{2}-\d{4}$/',
                $request->filter["tanggal-transaksi"],
            )
        ) {
            return response()->json(
                [
                    "message" =>
                        'Tidak dapat mencetak rekap penerimaan!<br> <span class="text-danger">*</span>Tanggal transaksi pembayaran tidak boleh kosong',
                ],
                422,
            );
        }

        $filters = [];
        $filter_scctbill = [];
        $filter = $request->input("filter");
        if ($filter) {
            foreach ($filter as $key => $val) {
                if (
                    is_array($val) ||
                    (strtolower($val) != "all" && $val !== null && $val !== "")
                ) {
                    $colName = match ($key) {
                        "dari_tanggal",
                        "sampai_tanggal"
                        => "scctbill.FTGLTagihan",
                        "tanggal-transaksi" => "scctbill.PAIDDT",
                        "tahun_akademik" => "scctbill.BTA",
                        "post" => "scctbill.BILLNM",
                        "unit" => "scctcust.CODE01",
                        "kelas" => "scctcust.DESC02",
                        "siswa" => "scctcust.nmcust",
                        "custid" => "scctbill.CUSTID",
                        "metode_bayar" => "scctbill.FIDBANK",
                        default => null,
                    };

                    switch ($key) {
                        case "tanggal-transaksi":
                            if (
                                preg_match(
                                    '/^\d{2}-\d{2}-\d{4} [-\/~] \d{2}-\d{2}-\d{4}$/',
                                    $val,
                                )
                            ) {
                                $val = preg_replace("/[-\/~]/", "-", $val);

                                [$startDate, $endDate] = explode(" - ", $val);
                                $startDate = \Illuminate\Support\Carbon::createFromFormat(
                                    "d-m-Y",
                                    $startDate,
                                )->startOfDay();
                                $endDate = Carbon::createFromFormat(
                                    "d-m-Y",
                                    $endDate,
                                )->endOfDay();
                                if ($startDate && $endDate) {
                                    $colName &&
                                    ($filters[] = [
                                        $colName,
                                        $startDate,
                                        $endDate,
                                        "whereBetween",
                                    ]);
                                }
                            }
                            break;
                        case "metode_bayar":
                            if ($val === "NULL") {
                                $colName && ($filters[] = [$colName, "=", null]);
                            } else if ($val === "empty") {
                                $colName && ($filters[] = [$colName, "=", '']);
                            } else {
                                $colName && ($filters[] = [$colName, "like", "$val"]);
                            }
                            break;
                        case "kelas":
                            $val = explode("~", $val);
                            if (count($val) == 3) {
                                $filters[] = ["scctcust.CODE02", "=", $val[0]];
                                $filters[] = ["scctcust.DESC02", "=", $val[1]];
                                $filters[] = ["scctcust.DESC03", "=", $val[2]];
                            }
                            break;
                        case "post":
                            $array = array_filter($val, function ($value) {
                                return $value !== "all";
                            });
                            if (count($array) > 0) {
                                $colName &&
                                ($filters[] = [$colName, "in", $array]);
                            }
                            break;
                        case 'siswa':
                            $val = is_numeric($val) ? $val : "%" . $val . "%";
                            $colName = is_numeric($val)
                                ? "scctcust.nocust"
                                : $colName;
                            $colName && ($filters[] = [$colName, "like", $val]);
                            break;
                        default:
                            $colName && ($filters[] = [$colName, "=", $val]);
                            break;
                    }
                }
            }
        }

        $filter_main = [];

        foreach ($filters as $item) {
            if (str_contains($item[0], "scctbill")) {
                $filter_scctbill[] = $item;
            } else {
                $filter_main[] = $item;
            }
        }

        $whereAny = [];

        $select = array_unique([
            // ...$whereAny,
            // "scctbill.*",
            "u_akun.KodeAkun",
            "u_akun.NamaAkun",
        ]);

        try {
            // $mstTagihan = mst_tagihan::select(["tagihan"])
            //     ->where(function ($query) use ($post) {
            //         if ($post) {
            //             $query->whereIn("tagihan", $post);
            //         }
            //     })
            //     //                    ->orderByRaw('kode IS NULL')
            //     //                    ->orderBy('kode', 'asc')
            //     ->orderByRaw(
            //         "
            //             CASE
            //                 WHEN kode BETWEEN '07' AND '12' THEN 0
            //                 WHEN kode BETWEEN '01' AND '06' THEN 1
            //                 ELSE 2
            //             END,
            //             kode ASC
            //         ",
            //     )
            //     ->get();

            if ($this->unitScope) {
                $filterInput = $request->input("filter", []);
                $filterInput["unit"] = $this->unitScope;
                $request->merge(["filter" => $filterInput]);
                $hasUnitFilter = collect($filter_main)->contains(fn ($f) => ($f[0] ?? null) === "scctcust.CODE01");
                if (!$hasUnitFilter) {
                    $filter_main[] = ["scctcust.CODE01", "=", $this->unitScope];
                }
            }

            $kelas = mst_kelas::query()
                ->when($this->unitScope, function ($q) {
                    $desc = mst_sekolah::query()
                        ->whereRaw('TRIM(CODE01) = ?', [$this->unitScope])
                        ->value('DESC01');
                    $q->where(function ($inner) use ($desc) {
                        $inner->whereRaw('TRIM(unit) = ?', [$this->unitScope]);
                        if ($desc) {
                            $inner->orWhereRaw('UPPER(TRIM(unit)) = ?', [strtoupper(trim((string) $desc))]);
                        }
                    });
                })
                ->get();

            // Pola referensi:
            // scctbill a JOIN scctbill_detail b ON CUSTID+BILLCD
            // WHERE PAIDDT / PAIDST=1 / FSTSBolehBayar=1 → SUM(b.BILLAM)
            $records = DB::connection('DATA_MYSQL')->table("scctbill")
                ->join("scctbill_detail", function ($join) {
                    $join->on("scctbill.CUSTID", "=", "scctbill_detail.CUSTID")
                        ->on("scctbill.BILLCD", "=", "scctbill_detail.BILLCD");
                })
                ->join("u_akun", "u_akun.KodeAkun", "=", "scctbill_detail.KodePost")
                ->join("scctcust", "scctcust.CUSTID", "=", "scctbill.CUSTID")
                ->where("scctbill.PAIDST", 1)
                ->where("scctbill.FSTSBolehBayar", 1)
                ->whereNotNull("scctbill.PAIDDT")
                ->where("scctcust.STCUST", 1)
                ->where(function ($query) use ($filter_scctbill) {
                    foreach ($filter_scctbill as $filter) {
                        switch (\count($filter)) {
                            case 3:
                                $filter[1] === "in"
                                    ? $query->whereIn($filter[0], $filter[2])
                                    : $query->where($filter[0], $filter[1], $filter[2]);
                                break;
                            case 4:
                                $filter[3] === "whereBetween"
                                    ? $query->whereBetween($filter[0], [$filter[1], $filter[2]])
                                    : $query->{$filter[3]}($filter[0], $filter[1], $filter[2]);
                                break;
                        }
                    }
                })
                ->where(function ($query) use ($filter_main) {
                    foreach ($filter_main as $filter) {
                        switch (count($filter)) {
                            case 3:
                                $filter[1] === "in"
                                    ? $query->whereIn($filter[0], $filter[2])
                                    : $query->where($filter[0], $filter[1], $filter[2]);
                                break;
                            case 4:
                                $filter[3] === "whereBetween"
                                    ? $query->whereBetween($filter[0], [$filter[1], $filter[2]])
                                    : $query->{$filter[3]}($filter[0], $filter[1], $filter[2]);
                                break;
                        }
                    }
                })
                ->when($this->unitScope, function ($q) {
                    $q->whereRaw('TRIM(CAST(scctcust.CODE01 AS CHAR)) = ?', [$this->unitScope]);
                })
                ->select([
                    "u_akun.KodeAkun",
                    "u_akun.NamaAkun",
                    DB::raw("TRIM(COALESCE(scctbill.BTA, '')) as BTA"),
                    DB::raw("TRIM(COALESCE(scctbill.BILLNM, '')) as bill_name"),
                    DB::raw("TRIM(COALESCE(CAST(scctbill.BILLAC AS CHAR), '')) as BILLAC"),
                ])
                // Tahun akademik terbaru di atas, lalu periode ASC
                ->orderByRaw("TRIM(COALESCE(scctbill.BTA, '')) DESC")
                ->orderBy("u_akun.NamaAkun", "asc")
                ->orderByRaw("TRIM(COALESCE(CAST(scctbill.BILLAC AS CHAR), '')) ASC")
                ->orderByRaw("TRIM(COALESCE(scctbill.BILLNM, '')) ASC")
                ->groupBy(
                    "u_akun.KodeAkun",
                    "u_akun.NamaAkun",
                    DB::raw("TRIM(COALESCE(scctbill.BTA, ''))"),
                    DB::raw("TRIM(COALESCE(scctbill.BILLNM, ''))"),
                    DB::raw("TRIM(COALESCE(CAST(scctbill.BILLAC AS CHAR), ''))"),
                );

            foreach ($kelas as $val) {
                $id_kelas = addslashes((string) $val["id"]);
                $jenjang = addslashes(trim((string) ($val["jenjang"] ?? "")));
                $kelasNama = addslashes(trim((string) ($val["kelas"] ?? "")));
                // CODE03 bisa id kelas atau nama; fallback DESC02/DESC03
                $records->addSelect(
                    DB::raw(
                        "SUM(CASE
                            WHEN TRIM(CAST(scctcust.CODE03 AS CHAR)) = '{$id_kelas}' THEN scctbill_detail.BILLAM
                            WHEN TRIM(CAST(scctcust.DESC02 AS CHAR)) = '{$jenjang}'
                                 AND TRIM(CAST(scctcust.DESC03 AS CHAR)) = '{$kelasNama}' THEN scctbill_detail.BILLAM
                            WHEN TRIM(CAST(scctcust.DESC02 AS CHAR)) = '{$jenjang}'
                                 AND TRIM(CAST(scctcust.CODE03 AS CHAR)) = '{$kelasNama}' THEN scctbill_detail.BILLAM
                            ELSE 0
                        END) AS '{$id_kelas}'",
                    ),
                );
            }
            // Total per baris (semua kelas)
            $records->addSelect(DB::raw("SUM(scctbill_detail.BILLAM) AS row_total"));

            //            $records = $records->get();
            $records = DB::connection('DATA_MYSQL')->table(DB::raw("({$records->toSql()}) as sub"))
                ->mergeBindings($records)
                ->where(function ($q) use ($kelas) {
                    foreach ($kelas as $val) {
                        $id_kelas = $val["id"];
                        // $namaPost = $val["jenjang"];
                        $q->orWhere($id_kelas, ">", 0);
                    }
                })
                ->orderByRaw("BTA DESC")
                ->orderBy("NamaAkun", "asc")
                ->orderByRaw("BILLAC ASC")
                ->orderBy("bill_name", "asc")
                ->get();

            if (!$records || !$kelas) {
                throw new \Exception("Gagal mengambil data tagihan");
            }

            $keepKeys = ["KodeAkun", "NamaAkun", "BTA", "bill_name", "BILLAC", "row_total"];
            $zeroColumns = [];
            $filtered = $records->map(function ($item) use (
                $records,
                &$zeroColumns,
                $keepKeys,
            ) {
                $zeroColumns = collect($item)
                    ->keys()
                    ->filter(function ($key) use ($records, $keepKeys) {
                        if (in_array($key, $keepKeys, true)) {
                            return false;
                        }
                        return $records
                            ->pluck($key)
                            ->every(fn($value) => $value == 0);
                    });

                return collect($item)->except($zeroColumns);
            });

            $zeroColumns = collect($zeroColumns);

            $kelasClean = $kelas
                ->reject(fn($item) => $zeroColumns->contains($item->id))
                ->values();

            return response()->json(
                ["data" => $filtered, "kelas" => $kelasClean],
                200,
            );
        } catch (\Throwable $e) {
            return response()->json(
                [
                    "message" =>
                        "Tidak dapat mencetak rekap penerimaan!<br> *Silahkan hubungi administrator",
                    "error" => $e->getMessage(),
                ],
                422,
            );
        }
    }
}
