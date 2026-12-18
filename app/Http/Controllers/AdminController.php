<?php

namespace App\Http\Controllers;

use App\Models\scctbill;
use App\Models\scctcust;
use App\Support\UnitScope;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $monthsDaily = [
            'January' => 'Jan',
            'February' => 'Feb',
            'March' => 'Mar',
            'April' => 'Apr',
            'May' => 'Mei',
            'June' => 'Jun',
            'July' => 'Jul',
            'August' => 'Ags',
            'September' => 'Sep',
            'October' => 'Okt',
            'November' => 'Nov',
            'December' => 'Des',
        ];

        $today = Carbon::now();
        $unitScope = UnitScope::current();

        $taighanDibayar = scctbill::query()
            ->leftJoin('scctcust', 'scctcust.CUSTID', '=', 'scctbill.CUSTID')
            ->select([
                DB::raw('DATE(scctbill.PAIDDT) as date'),
                DB::raw('COUNT(*) as count'),
            ])
            ->where('scctbill.PAIDDT', '>=', Carbon::now()->subDays(7))
            ->where('scctbill.FSTSBolehBayar', 1)
            ->where('scctbill.PAIDST', 1)
            ->when($unitScope, fn ($q) => UnitScope::apply($q, $unitScope))
            ->groupBy(DB::raw('DATE(scctbill.PAIDDT)'))
            ->orderBy('date', 'ASC')
            ->get();

        $hasilTagihanDibayar = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $today->copy()->subDays($i)->format('Y-m-d');
            $hasilTagihanDibayar[$date] = 0;
        }
        foreach ($taighanDibayar as $count) {
            $hasilTagihanDibayar[$count->date] = $count->count;
        }
        $chartTagihanDibayar = collect($hasilTagihanDibayar)->map(function ($count, $date) use ($monthsDaily) {
            return [
                'date' => $this->formatDateIndonesian($date, $monthsDaily),
                'count' => $count,
            ];
        })->values();

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $tahunTersedia = scctbill::query()
            ->where('PAIDST', 1)
            ->where('FSTSBolehBayar', 1)
            ->whereNotNull('PAIDDT')
            ->selectRaw('YEAR(PAIDDT) as tahun')
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun')
            ->filter()
            ->map(fn ($tahun) => (int) $tahun)
            ->values()
            ->toArray();

        $tahunDipilih = (int) $request->query('tahun', Carbon::now()->year);
        if (!in_array($tahunDipilih, $tahunTersedia, true)) {
            $tahunDipilih = $tahunTersedia[0] ?? Carbon::now()->year;
        }

        $tagihanDibayarBulanan = scctbill::query()
            ->leftJoin('scctcust', 'scctcust.CUSTID', '=', 'scctbill.CUSTID')
            ->select([
                DB::raw('MONTH(scctbill.PAIDDT) as bulan'),
                DB::raw('COUNT(*) as count'),
            ])
            ->whereYear('scctbill.PAIDDT', $tahunDipilih)
            ->where('scctbill.PAIDST', 1)
            ->where('scctbill.FSTSBolehBayar', 1)
            ->whereNotNull('scctbill.PAIDDT')
            ->when($unitScope, fn ($q) => UnitScope::apply($q, $unitScope))
            ->groupBy(DB::raw('MONTH(scctbill.PAIDDT)'))
            ->orderBy('bulan', 'ASC')
            ->get()
            ->keyBy('bulan');

        $chartTagihanDibayarBulanan = collect($months)
            ->map(function ($namaBulan, $nomorBulan) use ($tagihanDibayarBulanan) {
                return [
                    'date' => $namaBulan,
                    'count' => (int) ($tagihanDibayarBulanan[$nomorBulan]->count ?? 0),
                ];
            })
            ->values();

        $data['chartTagihanDibayar'] = $chartTagihanDibayar;
        $data['chartTagihanDibayarBulanan'] = $chartTagihanDibayarBulanan;
        $data['tahun_tahun'] = $tahunTersedia;
        $data['tahun_dipilih'] = $tahunDipilih;
        $data['tagihan_baru_dibayar'] = scctbill::query()
            ->leftJoin('scctcust', 'scctcust.CUSTID', 'scctbill.CUSTID')
            ->select([
                'scctbill.AA',
                'scctbill.BILLNM',
                'scctbill.BILLAM',
                'scctbill.PAIDST',
                'scctbill.PAIDDT',
                'scctbill.BTA',
                'scctbill.FIDBANK',
                'scctbill.FUrutan',
                'scctcust.nmcust as nama',
                'scctcust.nocust',
                'scctcust.CODE02',
                'scctcust.DESC02',
                'scctcust.DESC04',
            ])
            ->where('scctbill.PAIDST', 1)
            ->where('scctbill.FSTSBolehBayar', 1)
            ->where('scctcust.STCUST', 1)
            ->when($unitScope, fn ($q) => UnitScope::apply($q, $unitScope))
            ->orderBy('PAIDDT', 'desc')
            ->take(5)
            ->get();

        // --- Statistik Tagihan (filter tahun pelajaran / aktif / alumni) ---
        $tahunPelajaranList = scctbill::query()
            ->where('FSTSBolehBayar', 1)
            ->whereNotNull('BTA')
            ->whereRaw("TRIM(BTA) <> ''")
            ->select('BTA')
            ->distinct()
            ->orderBy('BTA', 'desc')
            ->pluck('BTA')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values();

        $btaDefault = $this->currentTahunPelajaran();
        $btaDipilih = trim((string) $request->query('bta', $btaDefault));
        if ($btaDipilih === '' || $btaDipilih === 'all') {
            $btaDipilih = 'all';
        } elseif ($tahunPelajaranList->isNotEmpty() && !$tahunPelajaranList->contains($btaDipilih)) {
            // izinkan format 2026/2027 meski belum ada di list (fallback ke default jika benar-benar asing)
            if (!preg_match('#^\d{4}/\d{4}$#', $btaDipilih)) {
                $btaDipilih = $tahunPelajaranList->contains($btaDefault) ? $btaDefault : ($tahunPelajaranList->first() ?? 'all');
            }
        }

        $endOfMonth = Carbon::now()->endOfMonth();
        $btaFilter = $btaDipilih !== 'all' ? $btaDipilih : null;

        $statsSemua = $this->countTagihanStats($unitScope, $btaFilter);
        $statsAktif = $this->countTagihanStats($unitScope, $btaFilter, 'aktif');
        $statsAlumni = $this->countTagihanStats($unitScope, $btaFilter, 'alumni');

        // % terbayar untuk tahun pelajaran terpilih (atau default) sampai akhir bulan berjalan
        $btaUntukProgress = $btaDipilih !== 'all' ? $btaDipilih : $btaDefault;
        $statsBtaYtd = $this->countTagihanStats($unitScope, $btaUntukProgress, null, $endOfMonth);

        $bulanId = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        // Semester: Jul–Des = ganjil, Jan–Jun = genap
        $semesterLabel = ((int) Carbon::now()->month >= 7) ? 'ganjil' : 'genap';
        $btaLabelKartu = $btaDipilih !== 'all' ? $btaDipilih : $btaUntukProgress;

        $data['tahun_pelajaran_list'] = $tahunPelajaranList;
        $data['bta_dipilih'] = $btaDipilih;
        $data['bta_progress'] = $btaUntukProgress;
        $data['bta_label_kartu'] = $btaLabelKartu;
        $data['semester_label'] = $semesterLabel;
        $data['bulan_berjalan_label'] = ($bulanId[(int) $endOfMonth->month] ?? $endOfMonth->format('F'))
            . ' ' . $endOfMonth->year;

        $data['jumlah_tagihan_dibayar'] = $statsSemua['dibayar'];
        $data['jumlah_tagihan_belum_dibayar'] = $statsSemua['belum'];
        $data['persen_dibayar'] = $statsSemua['persen_dibayar'];
        $data['persen_belum'] = $statsSemua['persen_belum'];

        $data['aktif_dibayar'] = $statsAktif['dibayar'];
        $data['aktif_belum'] = $statsAktif['belum'];
        $data['aktif_persen_dibayar'] = $statsAktif['persen_dibayar'];
        $data['aktif_persen_belum'] = $statsAktif['persen_belum'];

        $data['alumni_dibayar'] = $statsAlumni['dibayar'];
        $data['alumni_belum'] = $statsAlumni['belum'];
        $data['alumni_persen_dibayar'] = $statsAlumni['persen_dibayar'];
        $data['alumni_persen_belum'] = $statsAlumni['persen_belum'];

        $data['bta_ytd_dibayar'] = $statsBtaYtd['dibayar'];
        $data['bta_ytd_belum'] = $statsBtaYtd['belum'];
        $data['bta_ytd_total'] = $statsBtaYtd['total'];
        $data['bta_ytd_persen_dibayar'] = $statsBtaYtd['persen_dibayar'];
        $data['bta_ytd_persen_belum'] = $statsBtaYtd['persen_belum'];

        return view('admin.index', $data);
    }

    /**
     * Tahun pelajaran berjalan (Juli–Juni).
     */
    private function currentTahunPelajaran(): string
    {
        $now = Carbon::now();
        if ((int) $now->month >= 7) {
            return $now->year . '/' . ($now->year + 1);
        }

        return ($now->year - 1) . '/' . $now->year;
    }

    private function normalizeBta(string $bta): string
    {
        return str_replace([' ', '-'], ['', '/'], trim($bta));
    }

    /**
     * @param  'aktif'|'alumni'|null  $siswaGroup
     * @return array{dibayar:int,belum:int,total:int,persen_dibayar:float,persen_belum:float}
     */
    private function countTagihanStats(
        ?string $unitScope,
        ?string $bta = null,
        ?string $siswaGroup = null,
        ?Carbon $paidUntil = null
    ): array {
        $base = scctbill::query()
            ->leftJoin('scctcust', 'scctcust.CUSTID', '=', 'scctbill.CUSTID')
            ->where('scctbill.FSTSBolehBayar', 1);

        UnitScope::apply($base, $unitScope);

        if ($bta) {
            $normalized = $this->normalizeBta($bta);
            $base->whereRaw(
                'REPLACE(REPLACE(TRIM(scctbill.BTA), " ", ""), "-", "/") = ?',
                [$normalized]
            );
        }

        if ($siswaGroup === 'aktif') {
            $base->where('scctcust.STCUST', 1)
                ->whereRaw(
                    "UPPER(TRIM(CONCAT(COALESCE(scctcust.DESC02,''), ' ', COALESCE(scctcust.DESC03,'')))) NOT LIKE '%ALUMNI%'"
                );
        } elseif ($siswaGroup === 'alumni') {
            $base->whereRaw(
                "UPPER(TRIM(CONCAT(COALESCE(scctcust.DESC02,''), ' ', COALESCE(scctcust.DESC03,'')))) LIKE '%ALUMNI%'"
            );
        }

        $dibayarQuery = (clone $base)->where('scctbill.PAIDST', 1);
        if ($paidUntil) {
            $dibayarQuery->whereNotNull('scctbill.PAIDDT')
                ->where('scctbill.PAIDDT', '<=', $paidUntil);
        }

        $dibayar = (int) $dibayarQuery->count('scctbill.AA');
        $belum = (int) (clone $base)->where('scctbill.PAIDST', 0)->count('scctbill.AA');
        $total = $dibayar + $belum;

        if ($total > 0) {
            $persenBelum = round($belum / $total * 100, 2);
            $persenDibayar = round(100 - $persenBelum, 2);
        } else {
            $persenBelum = 0.0;
            $persenDibayar = 0.0;
        }

        return [
            'dibayar' => $dibayar,
            'belum' => $belum,
            'total' => $total,
            'persen_dibayar' => $persenDibayar,
            'persen_belum' => $persenBelum,
        ];
    }

    private function formatDateIndonesian($date, $months)
    {
        $carbonDate = Carbon::parse($date);
        $day = $carbonDate->day;
        $monthName = $carbonDate->format('F');
        $monthIndonesian = $months[$monthName] ?? $monthName;

        return $monthIndonesian . ' ' . $day;
    }
}
