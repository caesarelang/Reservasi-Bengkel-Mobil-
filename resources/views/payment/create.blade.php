@extends('layouts.app')
@section('title', 'Input Pembayaran')
@section('content')

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body" id="app">
                        <h2>Input Pembayaran</h2>
                        <hr>
                        <form action="{{ url('payment?service_id=' . request()->query('service_id')) }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            @if (request()->query('service_id') && !empty(request()->query('service_id')))
                                <div class="mb-3">
                                    {{-- <label>Servis</label> --}}
                                    <input type="hidden" name="service_id" value="{{ request()->query('service_id') }}">
                                </div>
                            @else
                                <div class="mb-3">
                                    <label>Pilih Servis</label>
                                    <select class="form-control @error('service_id') is-invalid @enderror" name="service_id"
                                        required>
                                        <option value="">--Pilih--</option>
                                        @foreach ($services as $item)
                                            <option @if (old('service_id') == $item->id) selected @endif value="{{ $item->id }}">
                                                {{ $item->id }}</option>
                                        @endforeach
                                    </select>
                                    @error('service_id')
                                        <span class="invalid-feedback" role="alert">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>
                            @endif
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Pelanggan</label>
                                    <div class="h5">{{ $reservation->customer->name }}</div>
                                    <div class="small">No. HP/Telp: {{ $reservation->customer->phone ?? '-' }}</div>
                                    <div class="small">Alamat: {{ $reservation->customer->address ?? '-' }}</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Kendaraan</label>
                                    <div class="h5">{{ $vehicle->name }}</div>
                                    <div class="small">Nopol: {{ $vehicle->plate_number }}</div>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="h6">ID Servis: #
                                        {{ str_pad($reservation->service->id, 5, '0', STR_PAD_LEFT) }}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="h6">Tgl. Servis:
                                        {{ date('d/m/Y', strtotime($reservation->service->service_date)) }}</div>
                                    {{-- <div class="h6">Paket Layanan: {{ $reservation->package->name }}</div> --}}
                                </div>
                            </div>
                            
                            {{-- Tambahkan Catatan/Garansi --}}
                            @if($reservation->service->note && $reservation->service->note != '-')
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="text-info"><i class="fas fa-clipboard-list"></i> Catatan/Garansi Servis</label>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle"></i> {{ $reservation->service->note }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                            
                            {{-- Rincian Biaya --}}
                            <hr>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="text-primary"><i class="fas fa-receipt"></i> Rincian Biaya</label>
                                    <div class="card border-primary">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <span>Biaya Paket & Servis:</span>
                                                <span class="font-weight-bold">Rp {{ number_format(request()->query('package_price') + request()->query('service_fee'), 0, ',', '.') }}</span>
                                            </div>
                                            <div class="d-flex justify-content-between text-info">
                                                <span>Biaya Admin:</span>
                                                <span class="font-weight-bold">Rp 2.500</span>
                                            </div>
                                            <hr class="my-2">
                                            <div class="d-flex justify-content-between h5 text-primary">
                                                <span>Total Tagihan:</span>
                                                <span class="font-weight-bold">Rp {{ number_format((request()->query('package_price') + request()->query('service_fee')) + 2500, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <payment-input
                                :bill="{{ (request()->query('package_price') + request()->query('service_fee')) + 2500 }}">
                                <slot>
                                    @if (request()->query('reservation_id') && !empty(request()->query('reservation_id')))
                                        <a href="{{ url('reservation/' . request()->query('reservation_id')) }}"
                                            class="btn btn-secondary">Kembali</a>
                                    @else
                                        <a href="{{ url('service') }}" class="btn btn-secondary">Kembali</a>
                                    @endif
                                </slot>
                            </payment-input>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection