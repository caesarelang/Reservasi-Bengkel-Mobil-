@extends('layouts.app')
@section('title', 'Data Reservasi')
@section('content')

<div class="col-md-12">
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center">
                <h4 class="card-title">Data Reservasi</h4>
                <div class="ml-auto d-flex">
                    <!-- Enhanced Filter Form -->
                    <form method="GET" action="{{ url('reservation') }}" class="form-inline mr-2" id="filterForm">
                        <div class="row">
                            <!-- Filter Tanggal Range -->
                            <div class="col-md-3 mb-2">
                                <label class="sr-only">Tanggal Dari</label>
                                <input type="date" name="date_from" class="form-control form-control-sm" 
                                       placeholder="Tanggal Dari" value="{{ request('date_from') }}">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="sr-only">Tanggal Sampai</label>
                                <input type="date" name="date_to" class="form-control form-control-sm" 
                                       placeholder="Tanggal Sampai" value="{{ request('date_to') }}">
                            </div>
                            
                            <!-- Filter Nama Pelanggan -->
                            <div class="col-md-3 mb-2">
                                <input type="text" name="customer_name" class="form-control form-control-sm" 
                                       placeholder="Nama Pelanggan" value="{{ request('customer_name') }}">
                            </div>
    
                            
                            <!-- Filter Status Servis -->
                            <div class="col-md-3 mb-2">
                                <select name="service_status" class="form-control form-control-sm">
                                    <option value="">Semua Status</option>
                                    <option value="Pending" {{ request('service_status') == 'Pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="Process" {{ request('service_status') == 'Process' ? 'selected' : '' }}>Proses</option>
                                    <option value="Finish" {{ request('service_status') == 'Finish' ? 'selected' : '' }}>Selesai</option>
                                </select>
                            </div>
                            
                            <!-- Filter Kategori Service (untuk non-package) -->
                            <div class="col-md-3 mb-2">
                                <select name="service_category" class="form-control form-control-sm">
                                    <option value="">Semua Kategori</option>
                                    <option value="ringan" {{ request('service_category') == 'ringan' ? 'selected' : '' }}>Servis Ringan</option>
                                    <option value="sedang" {{ request('service_category') == 'sedang' ? 'selected' : '' }}>Servis Sedang</option>
                                    <option value="berat" {{ request('service_category') == 'berat' ? 'selected' : '' }}>Servis Berat</option>
                                    <option value="warranty_claim" {{ request('service_category') == 'warranty_claim' ? 'selected' : '' }}>Klaim Garansi</option>
                                </select>
                            </div>
                            
                            <!-- Filter Asal Reservasi -->
                            <div class="col-md-3 mb-2">
                                <select name="reservation_origin" class="form-control form-control-sm">
                                    <option value="">Semua Asal</option>
                                    <option value="Online" {{ request('reservation_origin') == 'Online' ? 'selected' : '' }}>Online/Aplikasi</option>
                                    <option value="Manual" {{ request('reservation_origin') == 'Manual' ? 'selected' : '' }}>Manual</option>
                                </select>
                            </div>
                            
                            <!-- Tombol Filter dan Reset -->
                            <div class="col-md-3 mb-2">
                                <div class="btn-group w-100">
                                    <button type="submit" class="btn btn-secondary btn-sm">
                                        <i class="fa fa-filter"></i> Filter
                                    </button>
                                    <a href="{{ url('reservation') }}" class="btn btn-warning btn-sm">
                                        <i class="fa fa-times"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="btn-group">
                            <a href="{{ url('reservation/create') }}" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Tambah Reservasi
                            </a>
                            <a href="{{ url('reservation/print-form') }}" class="btn btn-success">
                                <i class="fa fa-print"></i> Cetak Laporan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card-body">
            @if (session('flash-success'))
                <div class="alert alert-success">
                    {{ session('flash-success') }}
                </div>
            @endif
            @if (session('flash-danger'))
                <div class="alert alert-danger">
                    {{ session('flash-danger') }}
                </div>
            @endif
            
            <!-- Tampilkan filter yang sedang aktif -->
            @if(request()->hasAny(['date_from', 'date_to', 'customer_name', 'service_type', 'service_status', 'service_category', 'reservation_origin', 'filter_date']))
                <div class="alert alert-info">
                    <strong>Filter Aktif:</strong>
                    <ul class="mb-0 mt-2">
                        @if(request('filter_date'))
                            <li>Tanggal: {{ date('d/m/Y', strtotime(request('filter_date'))) }}</li>
                        @endif
                        @if(request('date_from') && request('date_to'))
                            <li>Periode: {{ date('d/m/Y', strtotime(request('date_from'))) }} - {{ date('d/m/Y', strtotime(request('date_to'))) }}</li>
                        @elseif(request('date_from'))
                            <li>Dari Tanggal: {{ date('d/m/Y', strtotime(request('date_from'))) }}</li>
                        @elseif(request('date_to'))
                            <li>Sampai Tanggal: {{ date('d/m/Y', strtotime(request('date_to'))) }}</li>
                        @endif
                        @if(request('customer_name'))
                            <li>Nama Pelanggan: "{{ request('customer_name') }}"</li>
                        @endif
                        @if(request('service_type'))
                            <li>Jenis Servis: 
                                @switch(request('service_type'))
                                    @case('package') Paket @break
                                    @case('non_package') Non-Paket @break
                                    @case('service_only') Jasa Saja @break
                                    @case('warranty_claim') Klaim Garansi @break
                                    @case('unknown') Belum Diketahui @break
                                    @default {{ request('service_type') }}
                                @endswitch
                            </li>
                        @endif
                        @if(request('service_status'))
                            <li>Status Servis: {{ request('service_status') }}</li>
                        @endif
                        @if(request('service_category'))
                            <li>Kategori Servis: 
                                @if(request('service_category') == 'warranty_claim')
                                    Klaim Garansi
                                @else
                                    {{ ucfirst(request('service_category')) }}
                                @endif
                            </li>
                        @endif
                        @if(request('reservation_origin'))
                            <li>Asal Reservasi: {{ request('reservation_origin') == 'Online' ? 'Online/Aplikasi' : 'Manual' }}</li>
                        @endif
                    </ul>
                    <a href="{{ url('reservation') }}" class="btn btn-sm btn-warning float-right">
                        <i class="fa fa-times"></i> Hapus Semua Filter
                    </a>
                </div>
            @endif
            
            <div class="table-responsive">
                <table id="reservation-table" class="display table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pelanggan</th>
                            <th>Jenis Service</th>
                            <th>Harga</th>
                            <th>Kendaraan</th>
                            <th>Keluhan</th>
                            <th>Tanggal Reservasi</th>
                            <th>Jam Reservasi</th>
                            <th>Asal</th>
                            <th width="200%">Status Servis</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            // Filter data di sisi view jika ada filter yang aktif
                            $filteredReservations = $reservation;
                            
                            if (request()->hasAny(['date_from', 'date_to', 'customer_name', 'service_type', 'service_status', 'service_category', 'reservation_origin'])) {
                                $filteredReservations = $reservation->filter(function($item) {
                                    $match = true;
                                    
                                    // Filter by date range
                                    if (request('date_from') && $item->reservation_date < request('date_from')) {
                                        $match = false;
                                    }
                                    if (request('date_to') && $item->reservation_date > request('date_to')) {
                                        $match = false;
                                    }
                                    
                                    // Filter by customer name
                                    if (request('customer_name') && $item->customer) {
                                        if (stripos($item->customer->name, request('customer_name')) === false) {
                                            $match = false;
                                        }
                                    }
                                    
                                    // Filter by service type
                                    if (request('service_type')) {
                                        $packageDetail = $item->package_detail;
                                        if (is_string($packageDetail)) {
                                            $packageDetail = json_decode($packageDetail, true);
                                            if (is_string($packageDetail)) {
                                                $packageDetail = json_decode($packageDetail, true);
                                            }
                                        }
                                        $packageDetail = is_array($packageDetail) ? $packageDetail : [];
                                        $packageType = $packageDetail['type'] ?? 'unknown';
                                        
                                        if ($packageType !== request('service_type')) {
                                            $match = false;
                                        }
                                    }
                                    
                                    // Filter by service status
                                    if (request('service_status') && $item->service->status !== request('service_status')) {
                                        $match = false;
                                    }
                                    
                                    // Filter by service category (including warranty_claim)
                                    if (request('service_category')) {
                                        $packageDetail = $item->package_detail;
                                        if (is_string($packageDetail)) {
                                            $packageDetail = json_decode($packageDetail, true);
                                            if (is_string($packageDetail)) {
                                                $packageDetail = json_decode($packageDetail, true);
                                            }
                                        }
                                        $packageDetail = is_array($packageDetail) ? $packageDetail : [];
                                        $packageType = $packageDetail['type'] ?? null;
                                        $serviceCategory = $packageDetail['service_category'] ?? null;
                                        
                                        if (request('service_category') == 'warranty_claim') {
                                            // Filter untuk warranty claim
                                            if ($packageType !== 'warranty_claim') {
                                                $match = false;
                                            }
                                        } else {
                                            // Filter untuk kategori service (ringan, sedang, berat)
                                            if ($serviceCategory !== request('service_category')) {
                                                $match = false;
                                            }
                                        }
                                    }
                                    
                                    // Filter by reservation origin
                                    if (request('reservation_origin') && $item->reservation_origin !== request('reservation_origin')) {
                                        $match = false;
                                    }
                                    
                                    return $match;
                                });
                            }
                        @endphp
                        
                        @foreach ($filteredReservations as $item)
                            @php
                                // Handle package_detail dengan lebih robust
                                $packageDetail = $item->package_detail;
                                
                                // Jika masih string, decode
                                if (is_string($packageDetail)) {
                                    $packageDetail = json_decode($packageDetail, true);
                                    
                                    // Handle double encoding jika masih ada
                                    if (is_string($packageDetail)) {
                                        $packageDetail = json_decode($packageDetail, true);
                                    }
                                }
                                
                                // Ensure $packageDetail is array
                                $packageDetail = is_array($packageDetail) ? $packageDetail : [];
                                
                                // Calculate total price
                                $totalPrice = 0;
                                if (isset($packageDetail['products']) && is_array($packageDetail['products'])) {
                                    // Untuk data baru dengan package_detail
                                    $totalPrice = collect($packageDetail['products'])->sum('price');
                                    // Tambahkan additional products jika ada
                                    if (isset($packageDetail['additional_products'])) {
                                        $totalPrice += collect($packageDetail['additional_products'])->sum('price');
                                    }
                                } elseif ($item->package && $item->package->products) {
                                    // Fallback untuk data lama
                                    $totalPrice = $item->package->products->sum('price');
                                }
                                
                                // Get package info
                                $packageName = $packageDetail['package_name'] ?? ($item->package ? $item->package->name : 'Data tidak tersedia');
                                $packageType = $packageDetail['type'] ?? 'unknown';
                                $serviceCategory = $packageDetail['service_category'] ?? null;
                                $serviceCategoryName = $packageDetail['service_category_name'] ?? null;
                                
                                // For warranty claims, price should be 0
                                if ($packageType === 'warranty_claim') {
                                    $totalPrice = 0;
                                }
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->customer ? $item->customer->name : '?' }}</td>
                                <td>
                                    <div>
                                        @if($packageType == 'warranty_claim')
                                            <strong>Klaim Garansi</strong>
                                            <br>
                                            <span class="badge badge-success">Klaim Garansi</span>
                                            @if(isset($packageDetail['warranty_info']))
                                                <br><small class="text-muted">{{ $packageDetail['warranty_info'] }}</small>
                                            @endif
                                        @elseif($packageType == 'non_package' && $serviceCategory)
                                            <strong>{{ $serviceCategoryName ?? ucfirst($serviceCategory) }}</strong>
                                            <br>
                                            @if($serviceCategory == 'ringan')
                                                <span class="badge badge-info">Ringan</span>
                                            @elseif($serviceCategory == 'sedang')
                                                <span class="badge badge-warning">Sedang</span>
                                            @elseif($serviceCategory == 'berat')
                                                <span class="badge badge-danger">Berat</span>
                                            @endif
                                        @elseif($packageType == 'package')
                                            <strong>{{ $packageName }}</strong>
                                            <br>
                                            <span class="badge badge-primary">Paket</span>
                                        @elseif($packageType == 'service_only')
                                            <strong>{{ $packageName }}</strong>
                                            <br>
                                            <span class="badge badge-warning">Jasa</span>
                                        @else
                                            <strong>{{ $packageName }}</strong>
                                            <br>
                                            <span class="badge badge-secondary">Non-Paket</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-between">
                                        <span>Rp</span>
                                        <span>{{ number_format($totalPrice, 0, ',', '.') }}</span>
                                    </div>
                                    @if($packageType === 'warranty_claim')
                                        <small class="text-success">GRATIS (Garansi)</small>
                                    @endif
                                </td>
                                <td>
                                    {!! $item->vehicle ? $item->vehicle->name . ' <br> <small><b>Nopol:</b> ' . $item->vehicle->plate_number . '</small>' : '?' !!}
                                </td>
                                <td>{{ $item->vehicle_complaint }}</td>
                                <td>
                                    {{ date('d/m/Y', strtotime($item->reservation_date)) }}
                                    @if ($item->attendance_confirmation)
                                        <div class="small">
                                            <hr class="mb-1 mt-1">
                                            Konfirmasi kedatangan: 
                                            @if ($item->attendance_confirmation == 'Not Present')
                                                <div class="text-danger">Tidak Jadi Datang</div>
                                                <small>{{ $item->attendance_message }}</small>
                                            @else
                                                <div class="text-success">Jadi Datang</div>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ date('H:i', strtotime($item->reservation_time)) }}</td>
                                <td>
                                    @if($item->reservation_origin == 'Online')
                                        <span class="badge badge-info">Aplikasi</span>
                                    @else
                                        <span class="badge badge-secondary">Manual</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @php
                                            if ($item->service->status == 'Process') {
                                                $badge = 'info';
                                            } elseif ($item->service->status == 'Finish') {
                                                $badge = 'success';
                                            } elseif ($item->service->status == 'Selesai') {
                                                $badge = 'warning';
                                            } else {
                                                $badge = 'warning';
                                            }
                                        @endphp
                                        <span class="badge badge-pill badge-{{ $badge }}">&nbsp;</span>
                                        @if ($item->service->status == 'Finish')
                                            <span style="min-width: 50px" class="ml-2">Pembayaran Lunas</span>
                                        @else
                                            <!-- Ganti Vue component dengan HTML select biasa -->
                                            <form class="ml-2" style="min-width: 100px"
                                                action="{{ url('service/' . $item->service->id . '/status?ref=reservation') }}"
                                                method="POST">
                                                @csrf
                                                @method('put')
                                                <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                                    <option value="Pending" {{ $item->service->status == 'Pending' ? 'selected' : '' }}>Pending</option>
                                                    <option value="Process" {{ $item->service->status == 'Process' ? 'selected' : '' }}>Proses</option>
                                                </select>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="form-button-action">
                                        <a title="Detail" data-toggle="tooltip"
                                           href="{{ url('reservation/' . $item->id) }}"
                                           class="btn btn-sm btn-success">
                                            <i class="fa fa-search"></i>
                                        </a>
                                        @if ($item->service->payment)
                                            <a title="Pembayaran" data-toggle="tooltip"
                                               href="{{ url('payment/' . $item->service->payment->id . '?reservation_id=' . $item->id) }}"
                                               class="btn btn-sm btn-danger">
                                                <i class="fa fa-credit-card"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if (count($filteredReservations) < 1)
                            <tr>
                                <td colspan="11" class="text-center">
                                    @if(request()->hasAny(['date_from', 'date_to', 'customer_name', 'service_type', 'service_status', 'service_category', 'reservation_origin', 'filter_date']))
                                        Tidak ada data yang sesuai dengan filter.
                                    @else
                                        Data kosong.
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            <div class="mt-3 d-flex justify-content-between align-items-center">
                <div class="text-muted">
                    Menampilkan {{ count($filteredReservations) }} dari {{ count($reservation) }} data
                    @if(request()->hasAny(['date_from', 'date_to', 'customer_name', 'service_type', 'service_status', 'service_category', 'reservation_origin', 'filter_date']))
                        (terfilter)
                    @endif
                </div>
                <div>
                    {{ $reservation->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
    $(document).ready(function() {
        // Initialize DataTable with custom options
        $('#reservation-table').DataTable({
            "pageLength": 10,
            "ordering": true,
            "searching": true,
            "info": true,
            "lengthChange": true,
            "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
            "language": {
                "lengthMenu": "Tampilkan _MENU_ data per halaman",
                "zeroRecords": "Data tidak ditemukan",
                "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
                "infoEmpty": "Tidak ada data tersedia",
                "infoFiltered": "(difilter dari _MAX_ total data)",
                "search": "Cari:",
                "paginate": {
                    "first": "Pertama",
                    "last": "Terakhir",
                    "next": "Berikutnya",
                    "previous": "Sebelumnya"
                }
            },
            "columnDefs": [
                { "orderable": false, "targets": [4, 10] }, // Disable sorting for action columns
                { "width": "200px", "targets": 9 } // Set width for status column
            ]
        });

        // Advanced Filter Toggle
        let filterVisible = false;
        $('#toggleAdvancedFilter').click(function() {
            if (filterVisible) {
                $('#advancedFilterPanel').hide();
                $(this).text('Tampilkan Filter Lanjutan');
                filterVisible = false;
            } else {
                $('#advancedFilterPanel').show();
                $(this).text('Sembunyikan Filter Lanjutan');
                filterVisible = true;
            }
        });

        // Auto-submit form when filter changes
        $('select[name="service_type"], select[name="service_status"], select[name="service_category"], select[name="reservation_origin"]').change(function() {
            // Uncomment line below for auto-submit
            // $('#filterForm').submit();
        });

        // Date validation
        $('input[name="date_from"]').change(function() {
            const fromDate = $(this).val();
            if (fromDate) {
                $('input[name="date_to"]').attr('min', fromDate);
            }
        });

        $('input[name="date_to"]').change(function() {
            const toDate = $(this).val();
            if (toDate) {
                $('input[name="date_from"]').attr('max', toDate);
            }
        });

        // Clear individual filters
        $('.clear-filter').click(function() {
            const target = $(this).data('target');
            $(`input[name="${target}"], select[name="${target}"]`).val('');
            $('#filterForm').submit();
        });

        // Quick filter buttons
        $('.quick-filter').click(function(e) {
            e.preventDefault();
            const filterType = $(this).data('filter');
            const filterValue = $(this).data('value');
            
            $(`[name="${filterType}"]`).val(filterValue);
            $('#filterForm').submit();
        });
    });

    // Export function (placeholder)
    function exportData(format) {
        const params = new URLSearchParams(window.location.search);
        params.set('export', format);
        window.open(`{{ url('reservation') }}?${params.toString()}`, '_blank');
    }
</script>

<style>
.filter-section {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.quick-filters {
    margin-bottom: 15px;
}

.quick-filters .btn {
    margin-right: 5px;
    margin-bottom: 5px;
}

.filter-active-indicator {
    position: relative;
}

.filter-active-indicator::after {
    content: '';
    position: absolute;
    top: -2px;
    right: -2px;
    width: 8px;
    height: 8px;
    background-color: #dc3545;
    border-radius: 50%;
    display: none;
}

.filter-active .filter-active-indicator::after {
    display: block;
}

.table th {
    background-color: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

@media (max-width: 768px) {
    .form-inline .col-md-3 {
        margin-bottom: 10px;
    }
    
    .table-responsive {
        font-size: 0.875rem;
    }
}
</style>
@endpush
@endsection