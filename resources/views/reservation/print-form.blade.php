@extends('layouts.app')
@section('title', 'Pilih Periode Cetak Laporan')
@section('content')

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="fa fa-print"></i> Pilih Periode Cetak Laporan
                </h4>
            </div>
            <div class="card-body">
                
                <!-- Form Cetak Laporan Bulanan -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fa fa-calendar"></i> Laporan Bulanan</h5>
                            </div>
                            <div class="card-body">
                                <form action="{{ url('reservation/print-monthly') }}" method="GET" target="_blank">
                                    <div class="mb-3">
                                        <label for="month" class="form-label">Pilih Bulan:</label>
                                        <select name="month" id="month" class="form-control" required>
                                            <option value="">-- Pilih Bulan --</option>
                                            <option value="1" {{ date('n') == 1 ? 'selected' : '' }}>Januari</option>
                                            <option value="2" {{ date('n') == 2 ? 'selected' : '' }}>Februari</option>
                                            <option value="3" {{ date('n') == 3 ? 'selected' : '' }}>Maret</option>
                                            <option value="4" {{ date('n') == 4 ? 'selected' : '' }}>April</option>
                                            <option value="5" {{ date('n') == 5 ? 'selected' : '' }}>Mei</option>
                                            <option value="6" {{ date('n') == 6 ? 'selected' : '' }}>Juni</option>
                                            <option value="7" {{ date('n') == 7 ? 'selected' : '' }}>Juli</option>
                                            <option value="8" {{ date('n') == 8 ? 'selected' : '' }}>Agustus</option>
                                            <option value="9" {{ date('n') == 9 ? 'selected' : '' }}>September</option>
                                            <option value="10" {{ date('n') == 10 ? 'selected' : '' }}>Oktober</option>
                                            <option value="11" {{ date('n') == 11 ? 'selected' : '' }}>November</option>
                                            <option value="12" {{ date('n') == 12 ? 'selected' : '' }}>Desember</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="year" class="form-label">Pilih Tahun:</label>
                                        <select name="year" id="year" class="form-control" required>
                                            <option value="">-- Pilih Tahun --</option>
                                            @for ($i = date('Y'); $i >= 2020; $i--)
                                                <option value="{{ $i }}" {{ date('Y') == $i ? 'selected' : '' }}>{{ $i }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fa fa-print"></i> Cetak Laporan Bulanan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Cetak Laporan Harian -->
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fa fa-calendar-day"></i> Laporan Harian</h5>
                            </div>
                            <div class="card-body">
                                <form action="{{ url('reservation/print-daily') }}" method="GET" target="_blank">
                                    <div class="mb-3">
                                        <label for="date" class="form-label">Pilih Tanggal:</label>
                                        <input type="date" name="date" id="date" class="form-control" 
                                               value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fa fa-info-circle"></i> 
                                            Laporan akan menampilkan semua reservasi pada tanggal yang dipilih
                                        </small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success btn-block">
                                        <i class="fa fa-print"></i> Cetak Laporan Harian
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tombol Kembali -->
                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <a href="{{ url('reservation') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> Kembali ke Daftar Reservasi
                        </a>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
$(document).ready(function() {
    // Set default values
    $('#month').val('{{ date("n") }}');
    $('#year').val('{{ date("Y") }}');
    $('#date').val('{{ date("Y-m-d") }}');
});
</script>
@endpush

@endsection