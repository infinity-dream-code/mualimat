@extends('layouts.admin_new')
@section('title',$dataTitle??$mainTitle??$title??'Dashboard')
@section('style')
    <link rel="stylesheet" href="{{asset('main/libs/apex-charts/apex-charts.css')}}"/>

@endsection

@section('content')
    <div class="row">
        <div class="col-lg-6 col-xxl-6 mb-6 order-3 order-xxl-1">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="card-title mb-0">
                        <h5 class="m-0 me-2 mb-1">Tagihan Dibayar</h5>
                        <p class="text-body mb-0">Total tagihan yang dibayar</p>
                    </div>
                    <a class="btn btn-outline-primary" href="{{route('admin.data-penerimaan.index')}}">
                        Detail
                    </a>
                </div>
                <div class="card-body">
                    <div id="tagihan_dibayar"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-xxl-6 mb-6 order-3 order-xxl-1">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h5 class="card-title m-0">Tagihan</h5>
                        <small class="text-body">
                            @if(($bta_dipilih ?? 'all') === 'all')
                                Semua tahun pelajaran
                            @else
                                Tahun pelajaran {{ $bta_dipilih }}
                            @endif
                        </small>
                    </div>
                    <form method="GET" action="{{ route('admin.index') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="tahun" value="{{ $tahun_dipilih ?? now()->year }}">
                        <label for="bta" class="mb-0 text-body">Thn Pelajaran</label>
                        <select id="bta" name="bta" class="form-select form-select-sm" style="min-width: 9rem;" onchange="this.form.submit()">
                            <option value="all" {{ ($bta_dipilih ?? 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                            @foreach(($tahun_pelajaran_list ?? []) as $btaOpt)
                                <option value="{{ $btaOpt }}" {{ ($bta_dipilih ?? '') === $btaOpt ? 'selected' : '' }}>
                                    {{ $btaOpt }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <p class="d-block mb-0 text-body">Jumlah Tagihan</p>
                        </div>
                        <h4 class="mb-0">{{ ($jumlah_tagihan_belum_dibayar ?? 0) + ($jumlah_tagihan_dibayar ?? 0) }}</h4>
                    </div>
                    <div class="row mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar">
                                <div class="avatar-initial bg-label-success rounded">
                                    <i class="ri-check-double-line ri-24px"></i>
                                </div>
                            </div>
                            <div class="card-info">
                                <h5 class="mb-0">{{ $jumlah_tagihan_dibayar ?? 0 }}</h5>
                                <p class="mb-0">Tagihan Dibayar</p>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar">
                                <div class="avatar-initial bg-label-danger rounded">
                                    <i class="ri-close-circle-line ri-24px"></i>
                                </div>
                            </div>
                            <div class="card-info">
                                <h5 class="mb-0">{{ $jumlah_tagihan_belum_dibayar ?? 0 }}</h5>
                                <p class="mb-0">Tagihan Belum Dibayar</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    @php
                        $persenDibayar = $persen_dibayar ?? 0;
                        $persenBelumDibayar = $persen_belum ?? 0;
                    @endphp
                    <div class="row">
                        <div class="col-4">
                            <div class="d-flex gap-2 align-items-center mb-2">
                                <div class="avatar avatar-xs flex-shrink-0">
                                    <div class="avatar-initial rounded bg-label-success">
                                        <i class="ri-check-line ri-24px"></i>
                                    </div>
                                </div>
                                <p class="mb-0">Dibayar</p>
                            </div>
                            <h4 class="mb-2">{{ $persenDibayar }}%</h4>
                        </div>
                        <div class="col-4">
                            <div class="divider divider-vertical">
                                <div class="divider-text">
                                    <span class="badge-divider-bg">*-*</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="d-flex gap-2 justify-content-end align-items-center mb-2">
                                <p class="mb-0">Belum Dibayar</p>
                                <div class="avatar avatar-xs flex-shrink-0">
                                    <div class="avatar-initial rounded bg-label-danger">
                                        <i class="ri-close-line ri-16px"></i>
                                    </div>
                                </div>
                            </div>
                            <h4 class="mb-2">{{ $persenBelumDibayar }}%</h4>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mt-4">
                        <div class="progress w-100 rounded" style="height: 12px;">
                            <div class="progress-bar bg-success" style="width: {{ $persenDibayar }}%" role="progressbar"
                                 aria-valuenow="{{ $persenDibayar }}" aria-valuemin="0" aria-valuemax="100"></div>
                            <div class="progress-bar bg-danger" role="progressbar"
                                 style="width: {{ $persenBelumDibayar }}%" aria-valuenow="{{ $persenBelumDibayar }}"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title m-0">
                        Siswa Aktif {{ $bta_label_kartu ?? '' }} {{ $semester_label ?? '' }}
                    </h5>
                    <small class="text-body">Bukan alumni · status aktif</small>
                </div>
                <div class="card-body">
                    <p class="mb-1 text-body">Total tagihan</p>
                    <h4 class="mb-3">{{ ($aktif_dibayar ?? 0) + ($aktif_belum ?? 0) }}</h4>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Dibayar: {{ $aktif_dibayar ?? 0 }}</span>
                        <span>Belum dibayar: {{ $aktif_belum ?? 0 }}</span>
                    </div>
                    <div class="progress rounded mb-3" style="height: 10px;">
                        <div class="progress-bar bg-success" style="width: {{ $aktif_persen_dibayar ?? 0 }}%"></div>
                        <div class="progress-bar bg-danger" style="width: {{ $aktif_persen_belum ?? 0 }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <strong class="text-success">{{ $aktif_persen_dibayar ?? 0 }}%</strong>
                        <strong class="text-danger">{{ $aktif_persen_belum ?? 0 }}%</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title m-0">
                        Alumni {{ $bta_label_kartu ?? '' }} {{ $semester_label ?? '' }}
                    </h5>
                    <small class="text-body">Lulus / kelas Alumni (termasuk tunggakan)</small>
                </div>
                <div class="card-body">
                    <p class="mb-1 text-body">Total tagihan</p>
                    <h4 class="mb-3">{{ ($alumni_dibayar ?? 0) + ($alumni_belum ?? 0) }}</h4>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Dibayar: {{ $alumni_dibayar ?? 0 }}</span>
                        <span>Belum dibayar: {{ $alumni_belum ?? 0 }}</span>
                    </div>
                    <div class="progress rounded mb-3" style="height: 10px;">
                        <div class="progress-bar bg-success" style="width: {{ $alumni_persen_dibayar ?? 0 }}%"></div>
                        <div class="progress-bar bg-danger" style="width: {{ $alumni_persen_belum ?? 0 }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <strong class="text-success">{{ $alumni_persen_dibayar ?? 0 }}%</strong>
                        <strong class="text-danger">{{ $alumni_persen_belum ?? 0 }}%</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title m-0">
                        Terbayar {{ $bta_progress ?? '' }} {{ $semester_label ?? '' }}
                    </h5>
                    <small class="text-body">
                        Sampai {{ $bulan_berjalan_label ?? now()->format('F Y') }}
                    </small>
                </div>
                <div class="card-body">
                    <p class="mb-1 text-body">Total tagihan {{ $bta_progress ?? '' }}</p>
                    <h4 class="mb-3">{{ $bta_ytd_total ?? 0 }}</h4>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Dibayar: {{ $bta_ytd_dibayar ?? 0 }}</span>
                        <span>Belum dibayar: {{ $bta_ytd_belum ?? 0 }}</span>
                    </div>
                    <div class="progress rounded mb-3" style="height: 10px;">
                        <div class="progress-bar bg-success" style="width: {{ $bta_ytd_persen_dibayar ?? 0 }}%"></div>
                        <div class="progress-bar bg-danger" style="width: {{ $bta_ytd_persen_belum ?? 0 }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-body small">Progres terbayar</div>
                            <h3 class="mb-0 text-success">{{ $bta_ytd_persen_dibayar ?? 0 }}%</h3>
                        </div>
                        <div class="text-end">
                            <div class="text-body small">Belum dibayar</div>
                            <h5 class="mb-0 text-danger">{{ $bta_ytd_persen_belum ?? 0 }}%</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12 col-md-6 mb-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="card-title m-0">SPP Dibayar Bulanan</h5>
                        <small class="text-body">Rekap Januari - Desember</small>
                    </div>
                    <form method="GET" action="{{ route('admin.index') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="bta" value="{{ $bta_dipilih ?? 'all' }}">
                        <label for="tahun" class="mb-0 text-body">Tahun</label>
                        <select id="tahun" name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                            @forelse($tahun_tahun as $tahun)
                                <option value="{{ $tahun }}" {{ (int) $tahun_dipilih === (int) $tahun ? 'selected' : '' }}>
                                    {{ $tahun }}
                                </option>
                            @empty
                                <option value="{{ now()->year }}">{{ now()->year }}</option>
                            @endforelse
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div id="tagihan_dibayar_bulanan"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 mb-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title m-0">Pembayaran Baru</h5>
                </div>
                <div class="card-body py-3 mb-3">
                    <ul class="timeline pb-0 mb-0">
                        @if(isset($tagihan_baru_dibayar))
                            @php
                                $codes = [
                                    '1140000' => 'Manual Cash',
                                    '1140001' => 'Manual BMI',
                                    '1140002' => 'Manual SALDO',
                                    '1140003' => 'Transfer Bank Lain',
                                    '1140004' => 'INFAQ',
                                    '1200001' => 'Loket Manual - Beasiswa',
                                    '1200002' => 'Loket Manual - Potongan',
                                ];
                            @endphp
                            @if($tagihan_baru_dibayar->count() == 0)
                                <li class="timeline-item timeline-item-transparent border-transparent">
                                    <span class="timeline-point timeline-point-gray"></span>
                                    <div class="timeline-event">
                                        <div class="timeline-header mb-2">
                                            <h6 class="mb-0">Tidak ada tagihan yang baru dibayar</h6>
                                        </div>
                                    </div>
                                </li>
                            @endif
                            @foreach($tagihan_baru_dibayar as $item)
                                <li class="timeline-item ps-6 border-success border-left-dashed">
                                    <span class="timeline-indicator-advanced text-success border-0 shadow-none">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-tabler icons-tabler-outline icon-tabler-circle-dashed-check">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M8.56 3.69a9 9 0 0 0 -2.92 1.95"/>
                                            <path d="M3.69 8.56a9 9 0 0 0 -.69 3.44"/>
                                            <path d="M3.69 15.44a9 9 0 0 0 1.95 2.92"/>
                                            <path d="M8.56 20.31a9 9 0 0 0 3.44 .69"/>
                                            <path d="M15.44 20.31a9 9 0 0 0 2.92 -1.95"/>
                                            <path d="M20.31 15.44a9 9 0 0 0 .69 -3.44"/>
                                            <path d="M20.31 8.56a9 9 0 0 0 -1.95 -2.92"/>
                                            <path d="M15.44 3.69a9 9 0 0 0 -3.44 -.69"/>
                                            <path d="M9 12l2 2l4 -4"/>
                                        </svg>
                                    </span>
                                    <div class="timeline-event ps-1">
                                        <div class="timeline-header">
                                            <h6 class="mb-0">{{$item->BILLNM}}</h6>
                                            <small class="text-dark">
                                                {{ \Carbon\Carbon::parse($item->PAIDDT)->isoFormat('dddd, D MMMM YYYY')}}
                                            </small>
                                        </div>
                                        <h6>@rupiah($item->BILLAM??0)</h6>
                                        <p class="mt-1 mb-0">{{$item->nama}} - {{$item->nis}}
                                            <br> {{$item->CODE02}} - {{$item->DESC02}} - {{$item->DESC04}}</p>
                                    </div>
                                </li>
                                <div class="border-0 border-success border-top border-dashed mb-2 "></div>
                            @endforeach
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script src="{{asset('main/libs/apex-charts/apexcharts.js')}}"></script>
    <script>
        let labelColor, headingColor, currentTheme, bodyColor;

        if (isDarkStyle) {
            labelColor = config.colors_dark.textMuted;
            headingColor = config.colors_dark.headingColor;
            bodyColor = config.colors_dark.bodyColor;
            currentTheme = 'dark';
        } else {
            labelColor = config.colors.textMuted;
            headingColor = config.colors.headingColor;
            bodyColor = config.colors.bodyColor;
            currentTheme = 'light';
        }

        // Chart Colors
        const chartColors = {
            donut: {
                series1: config.colors.success,
                series2: '#43ff64e6',
                series3: '#43ff6473',
                series4: '#43ff6433'
            },
            line: {
                series1: config.colors.success,
                series2: config.colors.success,
                series3: '#43ff64e6'
            }
        };
    </script>
    <script type="module">
        @php
            $maxCountTaighanDibayar = 10;
            $maxCountTagihanDibayarBulanan = 10;
        @endphp
        const dataHarian = [
            @foreach($chartTagihanDibayar as $item)
                @php
                    $maxCountTaighanDibayar = max($maxCountTaighanDibayar, $item['count'] ?? 0);
                @endphp
                {{$item['count']??0}},
            @endforeach
        ];
        const categoriesHarian = [
            @foreach($chartTagihanDibayar as $item)
                '{{$item['date']??'-'}}',
            @endforeach
        ];
        const dataBulanan = [
            @foreach($chartTagihanDibayarBulanan as $item)
                @php
                    $maxCountTagihanDibayarBulanan = max($maxCountTagihanDibayarBulanan, $item['count'] ?? 0);
                @endphp
                {{$item['count']??0}},
            @endforeach
        ];
        const categoriesBulanan = [
            @foreach($chartTagihanDibayarBulanan as $item)
                '{{$item['date']??'-'}}',
            @endforeach
        ];

        const reversedDataHarian = [...dataHarian].reverse();
        const reversedCategoriesHarian = [...categoriesHarian].reverse();

        const tagihanDibayarHarian = document.querySelector('#tagihan_dibayar'),
            tagihanDibayarHarianConfig = {
                series: [
                    {
                        name: 'Tagihan Dibayar',
                        type: 'column',
                        data: reversedDataHarian
                    },
                ],
                chart: {
                    height: 270,
                    type: 'bar',
                    stacked: false,
                    parentHeightOffset: 0,
                    toolbar: {
                        show: false
                    },
                    zoom: {
                        enabled: false
                    }
                },
                legend: {
                    show: true,
                    position: 'bottom',
                    markers: {
                        width: 8,
                        height: 8,
                        offsetX: -3
                    },
                    height: 40,
                    offsetY: 10,
                    itemMargin: {
                        horizontal: 10,
                        vertical: 0
                    },
                    fontSize: '15px',
                    fontFamily: 'Inter',
                    fontWeight: 400,
                    labels: {
                        colors: headingColor,
                        useSeriesColors: false
                    },
                    offsetY: 10
                },
                grid: {
                    strokeDashArray: 8
                },
                colors: [chartColors.line.series2],
                fill: {
                    opacity: [1, 1]
                },
                plotOptions: {
                    bar: {
                        columnWidth: '30%',
                        startingShape: 'rounded',
                        endingShape: 'rounded',
                        borderRadius: 4
                    }
                },
                dataLabels: {
                    enabled: false
                },
                xaxis: {
                    tickAmount: 10,
                    categories: reversedCategoriesHarian,
                    labels: {
                        style: {
                            colors: labelColor,
                            fontSize: '13px',
                            fontFamily: 'Inter',
                            fontWeight: 400
                        }
                    },
                    axisBorder: {
                        show: false
                    },
                    axisTicks: {
                        show: false
                    }
                },
                yaxis: {
                    tickAmount: 4,
                    min: 1,
                    max: {{$maxCountTaighanDibayar + 10}},
                    labels: {
                        style: {
                            colors: labelColor,
                            fontSize: '13px',
                            fontFamily: 'Inter',
                            fontWeight: 400
                        },
                        // formatter: function (val) {
                        //     return val + '%';
                        // }
                    }
                },
                responsive: [
                    {
                        breakpoint: 1400,
                        options: {
                            chart: {
                                height: 270
                            },
                            xaxis: {
                                labels: {
                                    style: {
                                        fontSize: '10px'
                                    }
                                }
                            },
                            legend: {
                                itemMargin: {
                                    vertical: 0,
                                    horizontal: 10
                                },
                                fontSize: '13px',
                                offsetY: 12
                            }
                        }
                    },
                    {
                        breakpoint: 1399,
                        options: {
                            chart: {
                                height: 415
                            },
                            plotOptions: {
                                bar: {
                                    columnWidth: '50%'
                                }
                            }
                        }
                    },
                    {
                        breakpoint: 982,
                        options: {
                            plotOptions: {
                                bar: {
                                    columnWidth: '30%'
                                }
                            }
                        }
                    },
                    {
                        breakpoint: 480,
                        options: {
                            chart: {
                                height: 250
                            },
                            legend: {
                                offsetY: 7
                            }
                        }
                    }
                ]
            };
        if (typeof tagihanDibayarHarian !== undefined && tagihanDibayarHarian !== null) {
            const chartHarian = new ApexCharts(tagihanDibayarHarian, tagihanDibayarHarianConfig);
            chartHarian.render();
        }

        const tagihanDibayarBulanan = document.querySelector('#tagihan_dibayar_bulanan'),
            tagihanDibayarBulananConfig = {
                series: [
                    {
                        name: 'SPP Dibayar',
                        type: 'column',
                        data: dataBulanan
                    }
                ],
                chart: {
                    height: 270,
                    type: 'bar',
                    stacked: false,
                    parentHeightOffset: 0,
                    toolbar: {
                        show: false
                    },
                    zoom: {
                        enabled: false
                    }
                },
                legend: {
                    show: true,
                    position: 'bottom',
                    markers: {
                        width: 8,
                        height: 8,
                        offsetX: -3
                    },
                    height: 40,
                    offsetY: 10,
                    itemMargin: {
                        horizontal: 10,
                        vertical: 0
                    },
                    fontSize: '15px',
                    fontFamily: 'Inter',
                    fontWeight: 400,
                    labels: {
                        colors: headingColor,
                        useSeriesColors: false
                    },
                    offsetY: 10
                },
                grid: {
                    strokeDashArray: 8
                },
                colors: [chartColors.line.series1],
                fill: {
                    opacity: [1, 1]
                },
                plotOptions: {
                    bar: {
                        columnWidth: '45%',
                        startingShape: 'rounded',
                        endingShape: 'rounded',
                        borderRadius: 4
                    }
                },
                dataLabels: {
                    enabled: false
                },
                xaxis: {
                    tickAmount: 12,
                    categories: categoriesBulanan,
                    labels: {
                        style: {
                            colors: labelColor,
                            fontSize: '13px',
                            fontFamily: 'Inter',
                            fontWeight: 400
                        }
                    },
                    axisBorder: {
                        show: false
                    },
                    axisTicks: {
                        show: false
                    }
                },
                yaxis: {
                    tickAmount: 4,
                    min: 0,
                    max: {{$maxCountTagihanDibayarBulanan + 10}},
                    labels: {
                        style: {
                            colors: labelColor,
                            fontSize: '13px',
                            fontFamily: 'Inter',
                            fontWeight: 400
                        }
                    }
                }
            };
        if (typeof tagihanDibayarBulanan !== undefined && tagihanDibayarBulanan !== null) {
            const chartBulanan = new ApexCharts(tagihanDibayarBulanan, tagihanDibayarBulananConfig);
            chartBulanan.render();
        }
    </script>
@endsection
