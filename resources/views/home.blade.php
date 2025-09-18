@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h4 class="mb-4">Selamat datang, {{ Auth::user()->name }}!</h4>
<div class="row">
    <div class="col-sm-6 col-lg-3">
        <div class="card p-3">
            <div class="d-flex align-items-center">
                <span class="stamp stamp-md bg-secondary mr-3">
                    <i class="fa fa-shopping-cart"></i>
                </span>
                <div>
                    <h5 class="mb-1">Total Paket Layanan</h5>
                    <h5 class="text-muted"><b><a href="#">{{ $tot_paket }}</a></b></h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card p-3">
            <div class="d-flex align-items-center">
                <span class="stamp stamp-md bg-success mr-3">
                    <i class="fa fa-users"></i>
                </span>
                <div>
                    <h5 class="mb-1">Total Customer</h5>
                    <h5 class="text-muted"><b><a href="#">{{ $tot_customer }}</a></b></h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card p-3">
            <div class="d-flex align-items-center">
                <span class="stamp stamp-md bg-danger mr-3">
                    <i class="fa fa-dollar-sign"></i>
                </span>
                <div>
                    <h5 class="mb-1">Total Pendapatan</h5>
                    <h5 class="text-muted"><b><a href="#">{{ number_format($tot_pendapatan, 0, ',', '.') }}</a></b></h5>
                </div>
            </div>
        </div>
    </div>

    <!-- Tambahan Card Servis Selesai -->
    <div class="col-sm-6 col-lg-3">
        <div class="card p-3">
            <div class="d-flex align-items-center">
                <span class="stamp stamp-md bg-info mr-3">
                    <i class="fa fa-clock"></i>
                </span>
                <div>
                    <h5 class="mb-1">Servis Selesai</h5>
                    <h5 class="text-muted"><b><a href="#">{{ $totalServisSelesai }}</a></b></h5>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <div class="card-head-row">
                    <form action="" method="GET" class="w-100">
                        @csrf
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                            <h5 class="mb-3 mb-md-0">Statistik 
                                @if($bulan_filter)
                                    ({{ \Carbon\Carbon::create($tahun_filter, $bulan_filter)->format('F Y') }})
                                @else
                                    (30 Hari Terakhir)
                                @endif
                            </h5>
                            <div class="d-flex flex-wrap w-90 gap-3">
                                <div class="flex-grow-1 me-2" style="min-width: 150px;">
                                    <select name="bulan" class="form-control form-control-sm">
                                        <option value="">Semua Bulan</option>
                                        @foreach ($months as $item)
                                            <option value="{{ $item->number }}" {{ $bulan_filter == $item->number ? 'selected' : '' }}>
                                                {{ $item->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="flex-grow-1 me-2" style="min-width: 150px;">
                                    <select name="tahun" class="form-control form-control-sm">
                                        @foreach ($years as $item)
                                            <option value="{{ $item->year }}" {{ $tahun_filter == $item->year ? 'selected' : '' }}>
                                                {{ $item->year }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="ms-md-auto">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card-body">
                <div class="chart-container mb-4" style="min-height: 375px">
                    <canvas id="statistik"></canvas>
                </div>

                <!-- Detail Breakdown -->
                <div class="mt-4">
                    <h6 class="mb-3">
                        <i class="fas fa-chart-bar"></i> 
                        Rincian Detail Service
                        @if($bulan_filter)
                            - {{ \Carbon\Carbon::create($tahun_filter, $bulan_filter)->format('F Y') }}
                        @else
                            - 7 Hari Terakhir
                        @endif
                    </h6>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Periode</th>
                                    <th>Tanggal</th>
                                    <th colspan="3" class="text-center bg-success text-white">Service Ringan</th>
                                    <th colspan="3" class="text-center bg-warning text-dark">Service Sedang</th>
                                    <th colspan="3" class="text-center bg-danger text-white">Service Berat</th>
                                </tr>
                                <tr class="table-secondary">
                                    <th></th>
                                    <th></th>
                                    <th class="text-center">Selesai</th>
                                    <th class="text-center">Belum</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Selesai</th>
                                    <th class="text-center">Belum</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Selesai</th>
                                    <th class="text-center">Belum</th>
                                    <th class="text-center">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($detailBreakdown as $detail)
                                <tr>
                                    <td><strong>{{ $detail['period'] }}</strong></td>
                                    <td class="text-muted">{{ $detail['date_range'] }}</td>
                                    
                                    <!-- Service Ringan -->
                                    <td class="text-center">
                                        <span class="badge badge-success">{{ $detail['services']['Ringan']['finished'] ?? 0 }}</span>
                                        @if(isset($detail['services']['Ringan']['debug']) && config('app.debug'))
                                        <br><small>{{ $detail['services']['Ringan']['debug']['with_category'] ?? 0 }}/{{ $detail['services']['Ringan']['debug']['total_in_period'] ?? 0 }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-secondary">{{ $detail['services']['Ringan']['pending'] ?? 0 }}</span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $detail['services']['Ringan']['total'] ?? 0 }}</strong>
                                    </td>
                                    
                                    <!-- Service Sedang -->
                                    <td class="text-center">
                                        <span class="badge badge-success">{{ $detail['services']['Sedang']['finished'] ?? 0 }}</span>
                                        @if(isset($detail['services']['Sedang']['debug']) && config('app.debug'))
                                        <br><small>{{ $detail['services']['Sedang']['debug']['with_category'] ?? 0 }}/{{ $detail['services']['Sedang']['debug']['total_in_period'] ?? 0 }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-secondary">{{ $detail['services']['Sedang']['pending'] ?? 0 }}</span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $detail['services']['Sedang']['total'] ?? 0 }}</strong>
                                    </td>
                                    
                                    <!-- Service Berat -->
                                    <td class="text-center">
                                        <span class="badge badge-success">{{ $detail['services']['Berat']['finished'] ?? 0 }}</span>
                                        @if(isset($detail['services']['Berat']['debug']) && config('app.debug'))
                                        <br><small>{{ $detail['services']['Berat']['debug']['with_category'] ?? 0 }}/{{ $detail['services']['Berat']['debug']['total_in_period'] ?? 0 }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-secondary">{{ $detail['services']['Berat']['pending'] ?? 0 }}</span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $detail['services']['Berat']['total'] ?? 0 }}</strong>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted">
                                        <em>Tidak ada data untuk periode ini</em>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary Cards -->
                    <div class="row mt-3">
                        @php
                            $totalFinished = collect($detailBreakdown)->sum(function($item) {
                                return $item['services']['Ringan']['finished'] + 
                                       $item['services']['Sedang']['finished'] + 
                                       $item['services']['Berat']['finished'];
                            });
                            
                            $totalPending = collect($detailBreakdown)->sum(function($item) {
                                return $item['services']['Ringan']['pending'] + 
                                       $item['services']['Sedang']['pending'] + 
                                       $item['services']['Berat']['pending'];
                            });
                        @endphp
                        
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6>Total Selesai</h6>
                                            <h4>{{ $totalFinished }}</h4>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-warning text-dark">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6>Total Belum Selesai</h6>
                                            <h4>{{ $totalPending }}</h4>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-clock fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6>Total Keseluruhan</h6>
                                            <h4>{{ $totalFinished + $totalPending }}</h4>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-chart-bar fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-gradient text-black">
            <div class="card-header">
                <div class="card-title text-black">Daily Sales</div>
            </div>
            <div class="card-body pb-0">
                <div class="pull-in">
                    <canvas id="dailySalesChart"></canvas>
                </div>
                <div class="mb-4 mt-2">
                    <h1 class="text-black">Rp {{ number_format($totalSalesToday ?? 0, 0, ',', '.') }}</h1>
                </div>
            </div>
        </div>

        <div class="card card-primary bg-primary-gradient w-100" style="height: 170px;">
            <div class="card-body">
                <h4 class="mb-1 fw-bold">Reservasi Belum Selesai Hari Ini</h4>
                <div id="task-complete" class="chart-circle mt-4 mb-3"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var bulan = <?= $bulan ?>;
        var reservasi = <?= $reservasi ?>;
        var servis = <?= $servis ?>;

        var statistikCtx = document.getElementById('statistik').getContext('2d');
        new Chart(statistikCtx, {
            type: 'line',
            data: {
                labels: bulan,
                datasets: [
                    {
                        label: 'Total Reservasi',
                        backgroundColor: 'rgba(26, 187, 156, 0.4)',
                        borderColor: 'rgba(26, 187, 156, 0.7)',
                        tension: 0.2,
                        fill: true,
                        data: reservasi
                    },
                    {
                        label: 'Servis Selesai',
                        backgroundColor: 'rgba(255, 99, 132, 0.4)',
                        borderColor: 'rgba(255, 99, 132, 0.7)',
                        tension: 0.2,
                        fill: true,
                        data: servis
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                }
            }
        });

        var ctx = document.getElementById('dailySalesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! $labels !!},
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: {!! $salesData !!},
                    fill: true,
                    borderColor: 'black',
                    backgroundColor: 'white',
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        var circle = Circles.create({
            id: 'task-complete',
            radius: 40,
            value: {{ $progress_process ?? 0 }},
            maxValue: 100,
            width: 10,
            text: function (value) { return value + '%' },
            colors: ['#ffcccb', '#ffffff'],
            duration: 400
        });
    });
</script>
@endpush