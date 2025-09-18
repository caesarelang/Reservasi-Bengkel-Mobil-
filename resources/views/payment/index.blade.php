@extends('layouts.app')
@section('title', 'Data Pembayaran')
@section('content')

<div class="col-md-12">
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center">
                <h4 class="card-title">Data Pembayaran</h4>
                <div class="ml-auto d-flex">
                    <form method="GET" action="{{ url('payment') }}" class="form-inline mr-2">
                        <div class="input-group">
                            <input type="date" name="filter_date" class="form-control" value="{{ request('filter_date', date('Y-m-d')) }}">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-secondary"><i class="fa fa-filter"></i> Filter</button>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Tombol Cetak dengan Dropdown -->
                    <div class="dropdown mr-2">
                        <button class="btn btn-info dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-print"></i> Cetak Rekap
                        </button>
                        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            <a class="dropdown-item" href="#" onclick="openPrintModal('daily')">
                                <i class="fa fa-calendar-day"></i> Cetak Harian
                            </a>
                            <a class="dropdown-item" href="#" onclick="openPrintModal('monthly')">
                                <i class="fa fa-calendar-alt"></i> Cetak Bulanan
                            </a>
                        </div>
                    </div>

                    <a href="{{ url('reservation') }}" class="btn btn-primary ml-auto">
                        <span class="oi oi-plus"></span> Lihat Reservasi
                    </a>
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
            @if(request('filter_date'))
                <div class="alert alert-info">
                    Menampilkan data pembayaran untuk tanggal: {{ date('d/m/Y', strtotime(request('filter_date'))) }}
                    <a href="{{ url('payment') }}" class="btn btn-sm btn-warning float-right">
                        <i class="fa fa-times"></i> Hapus Filter
                    </a>
                </div>
            @endif
            
            <div class="table-responsive">
                <table id="add-row" class="display table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Servis</th>
                            <th>Tagihan</th>
                            <th>Pembayaran</th>
                            <th>Kembalian</th>
                            <th>Catatan/Garansi</th>
                            <th>Penanggungjawab</th>
                            <th>Tanggal</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td># {{ $item->service->id }}</td>
                <td>Rp.{{ number_format($item->bill - 2500, 0, ',', '.') }}</td>               
                 <td>Rp.{{ $item->pay }}</td>
                                <td>Rp.{{ $item->change }}</td>
                                <td>
                                    @if($item->service && $item->service->note && $item->service->note != '-')
                                        <span class="badge badge-info" data-toggle="tooltip" title="{{ $item->service->note }}">
                                            <i class="fas fa-clipboard-list"></i> Ada Catatan
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $item->admin->name }}</td>
                                <td>{{ date('d/m/Y', strtotime($item->created_at)) }}</td>
                                <td>
                                    <a href="{{ url('payment/' . $item->id) }}" class="btn btn-sm btn-success">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        @if (count($payments) < 1)
                            <tr>
                                <td colspan="9" class="text-center">Data kosong.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            <div class="mt-3 d-flex justify-content-end">
                {{ $payments->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Modal Pilihan Cetak -->
<div class="modal fade" id="printModal" tabindex="-1" role="dialog" aria-labelledby="printModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="printModalLabel">Pilih Tanggal/Bulan untuk Cetak</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="printForm" action="{{ url('payment/print') }}" method="GET" target="_blank">
                <div class="modal-body">
                    <input type="hidden" name="type" id="printType">
                    
                    <!-- Form untuk Cetak Harian -->
                    <div id="dailyForm" style="display: none;">
                        <div class="form-group">
                            <label for="print_date">Pilih Tanggal:</label>
                            <input type="date" class="form-control" name="date" id="print_date" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    
                    <!-- Form untuk Cetak Bulanan -->
                    <div id="monthlyForm" style="display: none;">
                        <div class="form-group">
                            <label for="print_month">Pilih Bulan:</label>
                            <input type="month" class="form-control" name="month" id="print_month" value="{{ date('Y-m') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info">
                        <i class="fa fa-print"></i> Cetak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('script')
<script>
    $(document).ready(function() {
        // Add Row
        $('#add-row').DataTable({
            "pageLength": 5,
        });
        
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();
    });

    function openPrintModal(type) {
        $('#printType').val(type);
        
        if (type === 'daily') {
            $('#printModalLabel').text('Cetak Rekap Harian');
            $('#dailyForm').show();
            $('#monthlyForm').hide();
        } else if (type === 'monthly') {
            $('#printModalLabel').text('Cetak Rekap Bulanan');
            $('#dailyForm').hide();
            $('#monthlyForm').show();
        }
        
        $('#printModal').modal('show');
    }
</script>
@endpush

@endsection