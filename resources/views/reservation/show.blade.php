@extends('layouts.app')
@section('title', 'Detail Reservasi')
@section('content')

    <div class="row justify-content-center mb-3">
        <div class="col-md-5 mb-3">
            <div class="card">
                <div class="card-body">
                    <h2>Detail Reservasi / #{{ $reservation->id }} </h2>
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-borderless">
                            <tr>
                                <th width="150">Nama Pelanggan</th>
                                <td width="20">:</td>
                                <td>{{ $reservation->customer ? $reservation->customer->name : '?' }}</td>
                            </tr>
                            <tr>
                                <th>No. HP / Telp</th>
                                <td>:</td>
                                <td>{{ $reservation->customer ? $reservation->customer->phone : '?' }}</td>
                            </tr>
                            <tr>
                                <th>Kendaraan</th>
                                <td>:</td>
                                <td>{!! $reservation->vehicle ? $reservation->vehicle->name . ' <br> <small><b>Nopol:</b> ' . $reservation->vehicle->plate_number . '</small>' : '?' !!}
                                </td>
                            </tr>
                            <tr>
                                <th>Keluhan Kendaraan</th>
                                <td>:</td>
                                <td>{{ $reservation->vehicle_complaint }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Reservasi</th>
                                <td>:</td>
                                <td>{{ date('d/m/Y', strtotime($reservation->reservation_date)) }} -
                                    {{ date('H:i', strtotime($reservation->reservation_time)) }}</td>
                            </tr>
                            <tr>
                                <th>Montir Utama</th>
                                <td>:</td>
                                <td>
                                    @if ($reservation->service && $reservation->service->mechanic)
                                        <span class="badge badge-primary">{{ $reservation->service->mechanic->name }}</span>
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Montir Tambahan</th>
                                <td>:</td>
                                <td>
                                    @if ($reservation->service && $reservation->service->additional_mechanics && count($reservation->service->additional_mechanics) > 0)
                                        @foreach ($reservation->service->additional_mechanics as $mechanic)
                                            <span class="badge badge-secondary mr-1">{{ $mechanic['name'] }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">Tidak ada</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Total Montir</th>
                                <td>:</td>
                                <td>
                                    @if ($reservation->service)
                                        <span class="badge badge-info">{{ $reservation->service->getTotalMechanicsCount() }} orang</span>
                                    @else
                                        <span class="text-muted">0 orang</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ url('reservation') }}" class="btn btn-secondary">Kembali</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card">
                <div class="card-body">
                    <h2 class="d-flex justify-content-between">
                        Paket Layanan
                        @if ($reservation->service->payment)
                            <a href="{{ url('payment/' . $reservation->service->payment->id . '?reservation_id=' . $reservation->id) }}"
                                class="btn btn-danger"><i class="fa fa-credit-card"></i> Detail Pembayaran</a>
                        @endif
                    </h2>
                    <hr>
                    
                    @php
                        // Handle package_detail dengan 4 tipe layanan
                        $packageDetail = $reservation->package_detail;
                        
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
                        
                        // Get package info and products
                        $packageName = $packageDetail['package_name'] ?? ($reservation->package ? $reservation->package->name : 'Data tidak tersedia');
                        $packageType = $packageDetail['type'] ?? ($reservation->package ? 'package' : 'unknown');
                        $products = [];
                        $additionalProducts = [];
                        $serviceFee = 0;
                        $totalPrice = 0;
                        
                        // Handle berbagai tipe layanan
                        switch ($packageType) {
                            case 'package':
                            case 'non_package':
                                if (isset($packageDetail['products']) && is_array($packageDetail['products'])) {
                                    $products = $packageDetail['products'];
                                    $totalPrice = collect($products)->sum('price');
                                } elseif ($reservation->package && $reservation->package->products) {
                                    $products = $reservation->package->products->map(function($product) {
                                        return [
                                            'id' => $product->id,
                                            'name' => $product->name,
                                            'price' => $product->price,
                                        ];
                                    })->toArray();
                                    $totalPrice = $reservation->package->products->sum('price');
                                }
                                break;
                                
                            case 'service_only':
                                $products = [];
                                $serviceFee = $packageDetail['service_fee'] ?? 0;
                                $totalPrice = $serviceFee;
                                break;
                                
                            case 'unknown':
                                $products = $packageDetail['products'] ?? [];
                                $additionalProducts = $packageDetail['additional_products'] ?? [];
                                $totalPrice = collect($products)->sum('price') + collect($additionalProducts)->sum('price');
                                break;
                        }
                    @endphp
                    
                    <div class="table-responsive">
                        <table class="table table-borderless">
                            <tr>
                                <th>Tipe Layanan</th>
                                <td>:</td>
                                <td>
                                    @if($packageType == 'package')
                                        <span class="badge badge-primary">Layanan Paket</span>
                                    @elseif($packageType == 'non_package')
                                        <span class="badge badge-secondary">Layanan Non-Paket</span>
                                    @elseif($packageType == 'service_only')
                                        <span class="badge badge-success">Jasa Saja</span>
                                    @else
                                        <span class="badge badge-warning">Belum Diketahui</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Nama Paket/Layanan</th>
                                <td>:</td>
                                <td>{{ $packageName }}</td>
                            </tr>
                            @if($packageType == 'service_only')
                                <tr>
                                    <th>Biaya Jasa</th>
                                    <td>:</td>
                                    <td>Rp <b>{{ number_format($serviceFee, 0, ',', '.') }}</b></td>
                                </tr>
                            @else
                                <tr>
                                    <th>Total Harga</th>
                                    <td>:</td>
                                    <td>Rp <b>{{ number_format($totalPrice, 0, ',', '.') }}</b></td>
                                </tr>
                            @endif
                        </table>
                    </div>
                    
                    @if($packageType != 'service_only')
                        <h5>Detail Produk/Komponen:</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Produk/Komponen</th>
                                        <th>Harga</th>
                                        @if($packageType == 'unknown')
                                            <th>Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $no = 1; @endphp
                                    
                                    {{-- Produk utama --}}
                                    @if(count($products) > 0)
                                        @foreach ($products as $index => $product)
                                            <tr>
                                                <td>{{ $no++ }}</td>
                                                <td>{{ $product['name'] }}</td>
                                                <td>
                                                    <div class="d-flex justify-content-between">
                                                        <span>Rp</span> 
                                                        <span>{{ number_format($product['price'], 0, ',', '.') }}</span>
                                                    </div>
                                                </td>
                                                @if($packageType == 'unknown')
                                                    <td>
                                                        <span class="badge badge-info">Utama</span>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    @endif
    
                                    

                                    
@if($packageType == 'unknown' && count($additionalProducts) > 0)
    @foreach ($additionalProducts as $index => $product)
        <tr class="table-light">
            <td>{{ $no++ }}</td>
            <td>
                {{ $product['name'] }}
                <small class="text-muted d-block">Ditambahkan: {{ date('d/m/Y H:i', strtotime($product['added_at'])) }}</small>
            </td>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span> 
                    <span>{{ number_format($product['price'], 0, ',', '.') }}</span>
                </div>
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeProduct({{ $index }})">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
    @endforeach
@endif

@if(count($products) == 0 && count($additionalProducts) == 0)
    <tr>
        <td colspan="{{ $packageType == 'unknown' ? '4' : '3' }}" class="text-center">
            @if($packageType == 'unknown')
                Belum ada produk yang ditambahkan
            @else
                Tidak ada data produk
            @endif
        </td>
    </tr>
@endif
</tbody>
@if(count($products) > 0 || count($additionalProducts) > 0)
    <tfoot>
        <tr>
            <th colspan="{{ $packageType == 'unknown' ? '3' : '2' }}">Total</th>
            <th>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <span>{{ number_format($totalPrice, 0, ',', '.') }}</span>
                </div>
            </th>
            @if($packageType == 'unknown')
                <th></th>
            @endif
        </tr>
    </tfoot>
@endif
</table>
</div>



{{-- Tambahkan bagian ini di sini sebelum form tambah produk --}}
@if($packageType == 'unknown' && (count($products) > 0 || count($additionalProducts) > 0))
    <div class="card bg-success text-white mt-3">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h6 class="mb-1"><i class="fa fa-check-circle"></i> Produk Sudah Ditambahkan</h6>
                    <small>Kirim konfirmasi ke customer mengenai produk yang dibutuhkan untuk perbaikan kendaraan</small>
                </div>
                <div class="col-md-4 text-right">
<form 
  action="{{ route('reservation.send-product-confirmation', $reservation->id) }}" 
  method="POST"
  onsubmit="return confirm(
    'Apakah Anda yakin ingin mengirim konfirmasi produk ke customer?\n\n' +
    'Customer akan menerima detail produk dan estimasi biaya total: ' +
    'Rp {{ number_format($totalPrice, 0, ',', '.') }}'
  );"
>
  @csrf
  <button type="submit" class="btn btn-primary">
    Kirim Konfirmasi
  </button>
</form>

                </div>
            </div>
        </div>
    </div>
@endif



{{-- Form tambah produk untuk tipe 'unknown' --}}
@if($packageType == 'unknown' && $reservation->service->status != 'Finish')
    <div class="card bg-light mt-3">
        <div class="card-body">
            <h6><i class="fa fa-plus"></i> Tambah Produk</h6>
            <form id="addProductForm">
                @csrf
                <div class="row">
                    <div class="col-md-8">
                        <label>Pilih Produk</label>
                        <select multiple class="form-control" id="product_ids" name="product_ids[]" size="4">
                            @foreach($allProducts as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} - Rp {{ number_format($product->price, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Tahan Ctrl untuk pilih beberapa produk</small>
                    </div>
                    <div class="col-md-4">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-primary btn-block" onclick="addProducts()">
                            <i class="fa fa-plus"></i> Tambah Produk
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif
                    @else
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> Layanan ini hanya mencakup jasa tanpa produk/komponen.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>


    
    @if ($reservation->service->status != 'Finish')
        <div class="card">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <div class="card-body">
                        <h3>Servis</h3>
                        <hr>
                        
                        <!-- Display Current Mechanics if any -->
                        @if ($reservation->service->mechanic || ($reservation->service->additional_mechanics && count($reservation->service->additional_mechanics) > 0))
                            <div class="alert alert-info">
                                <h5><i class="fa fa-users"></i> Montir yang Ditugaskan:</h5>
                                @if ($reservation->service->mechanic)
                                    <div class="mb-2">
                                        <strong>Montir Utama:</strong> 
                                        <span class="badge badge-primary badge-lg">{{ $reservation->service->mechanic->name }}</span>
                                    </div>
                                @endif
                                
                                @if ($reservation->service->additional_mechanics && count($reservation->service->additional_mechanics) > 0)
                                    <div class="mb-2">
                                        <strong>Montir Tambahan:</strong>
                                        @foreach ($reservation->service->additional_mechanics as $mechanic)
                                            <span class="badge badge-secondary badge-lg mr-1">{{ $mechanic['name'] }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                
                                <div class="text-muted">
                                    <small><i class="fa fa-info-circle"></i> Total: {{ $reservation->service->getTotalMechanicsCount() }} montir</small>
                                </div>
                            </div>
                        @endif
                    {{-- Form Penagihan --}}
<form action="{{ url('payment/create') }}" method="GET">
    <input type="hidden" name="service_id" value="{{ $reservation->service->id }}">
    <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
    
    <!-- Tambahkan field montir yang hilang -->
    <input type="hidden" name="mechanic_id" value="{{ $reservation->service->mechanic ? $reservation->service->mechanic->id : '' }}">
    
    <!-- Tambahkan field montir tambahan -->
    @if ($reservation->service->additional_mechanics && count($reservation->service->additional_mechanics) > 0)
        @foreach ($reservation->service->additional_mechanics as $mechanic)
            <input type="hidden" name="additional_mechanics[]" value="{{ $mechanic['id'] }}">
        @endforeach
    @endif
    
    @php
        // Tentukan biaya servis berdasarkan kategori
        $defaultServiceFee = 50000; // Default biaya servis
        
        if ($packageType == 'non_package') {
            $serviceCategory = $packageDetail['service_category'] ?? null;
            
            switch ($serviceCategory) {
                case 'ringan':
                    $defaultServiceFee = 100000;
                    break;
                case 'sedang':
                    $defaultServiceFee = 150000;
                    break;
                case 'berat':
                    $defaultServiceFee = 250000;
                    break;
                default:
                    $defaultServiceFee = 50000; // Fallback jika kategori tidak ditemukan
            }
        }
        
        // Untuk tipe warranty_claim dan service_only, biaya servis tetap 0
        if ($packageType == 'warranty_claim' || $packageType == 'service_only') {
            $defaultServiceFee = 0;
        }
    @endphp
    
    <div class="row">
        <div class="col-md-8 mb-3">
            <div class="row">
                @if($packageType == 'warranty_claim')
                    <div class="col-6 mb-3">
                        <label>Biaya Servis <span class="badge badge-success">Gratis (Garansi)</span></label>
                        <input type="hidden" name="package_price" value="{{ $totalPrice }}">
                        <input type="number" name="service_fee" class="form-control" value="0" readonly>
                        <small class="text-muted">Biaya servis gratis karena klaim garansi</small>
                    </div>
                @elseif($packageType == 'service_only')
                    <div class="col-6 mb-3">
                        <label>Biaya Jasa (Sudah Termasuk)</label>
                        <input type="hidden" name="package_price" value="{{ $totalPrice }}">
                        <input type="number" name="service_fee" class="form-control" value="0" readonly>
                        <small class="text-muted">Biaya jasa sudah termasuk dalam paket</small>
                    </div>
                @elseif($packageType == 'non_package')
                    <div class="col-6 mb-3">
                        <label>
                            Biaya Servis
                            @if(isset($packageDetail['service_category']))
                                <span class="badge badge-info">
                                    {{ ucfirst($packageDetail['service_category_name'] ?? $packageDetail['service_category']) }}
                                </span>
                            @endif
                        </label>
                        <input type="hidden" name="package_price" value="{{ $totalPrice }}">
                        <input type="number" name="service_fee" class="form-control" value="{{ $defaultServiceFee }}" required>
                        <small class="text-muted">
                            @if(isset($packageDetail['service_category']))
                                Biaya servis otomatis berdasarkan kategori {{ $packageDetail['service_category_name'] ?? $packageDetail['service_category'] }}
                            @else
                                Biaya servis standar
                            @endif
                        </small>
                    </div>
                @else
                    <div class="col-6 mb-3">
                        <label>Biaya Servis</label>
                        <input type="hidden" name="package_price" value="{{ $totalPrice }}">
                        <input type="number" name="service_fee" class="form-control" value="{{ $defaultServiceFee }}" required>
                    </div>
                @endif
                
<div class="col-12 mb-3">
    <label>Garansi Servis <code>[opsional]</code></label>
    <select name="note" class="form-control">
        <option value="">-- Pilih Garansi --</option>
        <option value="Garansi 1 Bulan" {{ $reservation->service->note == 'Garansi 1 Bulan' ? 'selected' : '' }}>Garansi 1 Bulan</option>
        <option value="Garansi 3 Bulan" {{ $reservation->service->note == 'Garansi 3 Bulan' ? 'selected' : '' }}>Garansi 3 Bulan</option>
        <option value="Garansi 6 Bulan" {{ $reservation->service->note == 'Garansi 6 Bulan' ? 'selected' : '' }}>Garansi 6 Bulan</option>
        <option value="Garansi 12 Bulan" {{ $reservation->service->note == 'Garansi 12 Bulan' ? 'selected' : '' }}>Garansi 12 Bulan</option>
    </select>
</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-body">
                    <h5 class="card-title">Ringkasan Biaya</h5>
                    <hr>
                    @if($packageType == 'warranty_claim')
                        <div class="d-flex justify-content-between">
                            <span>Biaya Paket/Layanan:</span>
                            <span>Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Biaya Servis:</span>
                            <span class="text-success"><strong>Gratis</strong></span>
                        </div>
                        <div class="alert alert-success mt-2 mb-2 py-2">
                            <small><i class="fa fa-shield-alt"></i> Klaim Garansi - Biaya servis ditanggung</small>
                        </div>
                    @elseif($packageType == 'service_only')
                        <div class="d-flex justify-content-between">
                            <span>Biaya Jasa:</span>
                            <span>Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Biaya Servis Tambahan:</span>
                            <span id="service-fee-display">Rp 0</span>
                        </div>
                    @elseif($packageType == 'non_package')
                        <div class="d-flex justify-content-between">
                            <span>Biaya Paket/Layanan:</span>
                            <span>Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>
                                Biaya Servis
                                @if(isset($packageDetail['service_category']))
                                    <small class="text-muted">({{ ucfirst($packageDetail['service_category']) }})</small>
                                @endif
                            </span>
                            <span id="service-fee-display">Rp {{ number_format($defaultServiceFee, 0, ',', '.') }}</span>
                        </div>
                    @else
                        <div class="d-flex justify-content-between">
                            <span>Biaya Paket/Layanan:</span>
                            <span>Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Biaya Servis:</span>
                            <span id="service-fee-display">Rp {{ number_format($defaultServiceFee, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <hr>
                    <div class="d-flex justify-content-between font-weight-bold">
                        <span>Total Estimasi:</span>
                        <span id="total-cost">
                            @if($packageType == 'warranty_claim')
                                Rp {{ number_format($totalPrice, 0, ',', '.') }}
                            @else
                                Rp {{ number_format($totalPrice + $defaultServiceFee, 0, ',', '.') }}
                            @endif
                        </span>
                    </div>
                    
                    @if($packageType == 'non_package' && isset($packageDetail['service_category']))
                        <div class="alert alert-info mt-2 mb-2 py-2">
                            <small>
                                <i class="fa fa-info-circle"></i> 
                                Kategori {{ ucfirst($packageDetail['service_category_name'] ?? $packageDetail['service_category']) }} - 
                                Biaya servis Rp {{ number_format($defaultServiceFee, 0, ',', '.') }}
                            </small>
                        </div>
                    @endif
                    
                    <button type="submit" class="btn btn-primary btn-block mt-3">
                        <i class="fa fa-credit-card mr-1"></i>
                        Lakukan Penagihan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
                        
                        <!-- Form untuk update service -->
                        <hr>
                        <h4>Update Status Service</h4>
                        <form id="updateServiceForm" action="{{ url('service/' . $reservation->service->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="ref" value="{{ url()->current() }}">

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label>Montir Utama</label>
                                        <select name="mechanic_id" class="form-control" id="update_main_mechanic">
                                            <option value="">--Pilih Montir Utama--</option>
                                            @foreach ($mechanics as $item)
                                                <option value="{{ $item->id }}" @if ($reservation->service->mechanic && $item->id == $reservation->service->mechanic->id) selected @endif>
                                                    {{ $item->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label>Montir Tambahan</label>
                                <div class="border p-2" style="max-height: 150px; overflow-y: auto;">
                                    @foreach ($mechanics as $item)
                                        @php
                                            $isSelected = false;
                                            if ($reservation->service->additional_mechanics && count($reservation->service->additional_mechanics) > 0) {
                                                foreach ($reservation->service->additional_mechanics as $addMechanic) {
                                                    if ($addMechanic['id'] == $item->id) {
                                                        $isSelected = true;
                                                        break;
                                                    }
                                                }
                                            }
                                        @endphp
                                        <div class="form-check">
                                            <input class="form-check-input update-additional-mechanic-checkbox" 
                                                   type="checkbox" 
                                                   name="additional_mechanics[]" 
                                                   value="{{ $item->id }}" 
                                                   id="update_mechanic_{{ $item->id }}"
                                                   @if($isSelected) checked @endif>
                                            <label class="form-check-label" for="update_mechanic_{{ $item->id }}">
                                                {{ $item->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-save"></i> Update Service
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

@push('script')
<script>
$(document).ready(function() {
    // Update total cost when service fee changes
    $('input[name="service_fee"]').on('input', function() {
        var serviceFee = parseInt($(this).val()) || 0;
        var packagePrice = parseInt($('input[name="package_price"]').val()) || 0;
        var total = packagePrice + serviceFee;
        
        $('#service-fee-display').text('Rp ' + serviceFee.toLocaleString('id-ID'));
        $('#total-cost').text('Rp ' + total.toLocaleString('id-ID'));
    });
    
    // Prevent selecting same mechanic as main and additional (untuk form payment)
    $('#main_mechanic').on('change', function() {
        var mainMechanicId = $(this).val();
        
        // Uncheck additional mechanics if it's the same as main mechanic
        $('.additional-mechanic-checkbox').each(function() {
            if ($(this).val() == mainMechanicId) {
                $(this).prop('checked', false);
                $(this).prop('disabled', true);
            } else {
                $(this).prop('disabled', false);
            }
        });
    });
    
    // Prevent selecting main mechanic in additional mechanics (untuk form payment)
    $('.additional-mechanic-checkbox').on('change', function() {
        var mainMechanicId = $('#main_mechanic').val();
        var selectedMechanicId = $(this).val();
        
        if (selectedMechanicId == mainMechanicId && $(this).is(':checked')) {
            $(this).prop('checked', false);
            alert('Montir utama tidak bisa dipilih sebagai montir tambahan!');
        }
    });
    
    // Initialize disabled state on page load
    var initialMainMechanic = $('#main_mechanic').val();
    if (initialMainMechanic) {
        $('.additional-mechanic-checkbox').each(function() {
            if ($(this).val() == initialMainMechanic) {
                $(this).prop('disabled', true);
            }
        });
    }
    
    // Same logic for update form
    $('#update_main_mechanic').on('change', function() {
        var mainMechanicId = $(this).val();
        
        $('.update-additional-mechanic-checkbox').each(function() {
            if ($(this).val() == mainMechanicId) {
                $(this).prop('checked', false);
                $(this).prop('disabled', true);
            } else {
                $(this).prop('disabled', false);
            }
        });
    });
    
    $('.update-additional-mechanic-checkbox').on('change', function() {
        var mainMechanicId = $('#update_main_mechanic').val();
        var selectedMechanicId = $(this).val();
        
        if (selectedMechanicId == mainMechanicId && $(this).is(':checked')) {
            $(this).prop('checked', false);
            alert('Montir utama tidak bisa dipilih sebagai montir tambahan!');
        }
    });
    
    // Initialize disabled state for update form
    var initialUpdateMainMechanic = $('#update_main_mechanic').val();
    if (initialUpdateMainMechanic) {
        $('.update-additional-mechanic-checkbox').each(function() {
            if ($(this).val() == initialUpdateMainMechanic) {
                $(this).prop('disabled', true);
            }
        });
    }
});
// Function untuk menambah produk (khusus tipe 'unknown')
function addProducts() {
    var selectedProducts = [];
    $('#product_ids option:selected').each(function() {
        selectedProducts.push($(this).val());
    });
    
    if (selectedProducts.length === 0) {
        alert('Pilih produk yang akan ditambahkan!');
        return;
    }
    
    $.ajax({
        url: '{{ url("reservation/" . $reservation->id . "/add-product") }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            product_ids: selectedProducts
        },
        success: function(response) {
            if (response.success) {
                alert(response.message);
                location.reload(); // Reload halaman untuk menampilkan produk baru
            } else {
                alert('Gagal menambah produk: ' + response.message);
            }
        },
        error: function(xhr) {
            var errors = xhr.responseJSON.errors;
            if (errors) {
                var errorMessage = '';
                for (var key in errors) {
                    errorMessage += errors[key].join('\n') + '\n';
                }
                alert('Error:\n' + errorMessage);
            } else {
                alert('Terjadi kesalahan saat menambah produk');
            }
        }
    });
}

// Function untuk menghapus produk (khusus tipe 'unknown')
function removeProduct(index) {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini?')) {
        $.ajax({
            url: '{{ url("reservation/" . $reservation->id . "/remove-product") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                product_index: index
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    location.reload(); // Reload halaman untuk menghapus tampilan produk
                } else {
                    alert('Gagal menghapus produk: ' + response.message);
                }
            },
            error: function(xhr) {
                alert('Terjadi kesalahan saat menghapus produk');
            }
        });
    }
}

// Function untuk mengirim konfirmasi produk
function sendProductConfirmation() {
    // Show more detailed confirmation modal
    if (confirm('Apakah Anda yakin ingin mengirim konfirmasi produk ke customer?\n\nCustomer akan menerima detail produk dan estimasi biaya total: Rp {{ number_format($totalPrice, 0, ",", ".") }}')) {
        
        const btn = $('#btnSendConfirmation');
        const originalHtml = btn.html();
        
        // Enhanced loading state
        btn.prop('disabled', true)
           .html('<i class="fas fa-spinner fa-spin"></i> Mengirim...')
           .removeClass('btn-primary')
           .addClass('btn-secondary');
        
        $.ajax({
            url: '{{ url("reservation/" . $reservation->id . "/send-product-confirmation") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            timeout: 10000, // 10 second timeout
            success: function(response) {
                if (response.success) {
                    // Show success message with auto-hide
                    showNotification('success', 'Konfirmasi berhasil dikirim ke customer!');
                    
                    // Reload page after short delay to show updated state
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    handleError(response.message || 'Gagal mengirim konfirmasi');
                    resetButton(btn, originalHtml);
                }
            },
            error: function(xhr, status, error) {
                let errorMessage = 'Terjadi kesalahan saat mengirim konfirmasi';
                
                if (status === 'timeout') {
                    errorMessage = 'Koneksi timeout. Silakan coba lagi.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                handleError(errorMessage);
                resetButton(btn, originalHtml);
            }
        });
    }
}
</script>
@endpush

@endsection