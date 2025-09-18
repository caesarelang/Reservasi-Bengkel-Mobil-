@extends('layouts.app')
@section('title', 'Input Pembayaran')
@section('content')

    {{-- Halaman Normal yang Ditampilkan --}}
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body" id="app">
                        <h2>Detail Pembayaran / #{{ $payment->id }}</h2>
                        <hr>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Pelanggan</label>
                                <div class="h5">{{ $payment->service->reservation->customer->name }}</div>
                                <div class="small">No. HP/Telp:
                                    {{ $payment->service->reservation->customer->phone ?? '-' }}</div>
                                <div class="small">Alamat: {{ $payment->service->reservation->customer->address ?? '-' }}
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Kendaraan</label>
                                <div class="h5">{{ $payment->service->reservation->vehicle->name }}</div>
                                <div class="small">Nopol: {{ $payment->service->reservation->vehicle->plate_number }}
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="h6">ID Servis: #
                                    {{ str_pad($payment->service->id, 5, '0', STR_PAD_LEFT) }}</div>
                                <div class="h6">Tgl. Servis:
                                    {{ date('d/m/Y', strtotime($payment->service->service_date)) }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="h6">ID Pembayaran: #
                                    {{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</div>
                                <div class="h6">Tgl. Bayar:
                                    {{ date('d/m/Y', strtotime($payment->created_at)) }}</div>
                            </div>
                        </div>
                        
                        {{-- Tambahkan Catatan/Garansi --}}
                        @if($payment->service && $payment->service->note && $payment->service->note != '-')
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="text-info"><i class="fas fa-clipboard-list"></i> Catatan/Garansi Servis</label>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> {{ $payment->service->note }}
                                    </div>
                                </div>
                            </div>
                        @endif
                        
                        <hr>
                        
                        {{-- Detail Montir --}}
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Montir Utama</label>
                                <div>
                                    @if ($payment->service && $payment->service->mechanic)
                                        <span class="badge badge-primary">{{ $payment->service->mechanic->name }}</span>
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Montir Tambahan</label>
                                <div>
                                    @if ($payment->service && $payment->service->additional_mechanics && count($payment->service->additional_mechanics) > 0)
                                        @foreach ($payment->service->additional_mechanics as $mechanic)
                                            <span class="badge badge-secondary mr-1">{{ $mechanic['name'] }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">Tidak ada</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Total Montir</label>
                                <div>
                                    @if ($payment->service)
                                        <span class="badge badge-info">{{ $payment->service->getTotalMechanicsCount() }} orang</span>
                                    @else
                                        <span class="text-muted">0 orang</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
<div class="table-responsive">
    <table class="table table-borderless">
        <tr>
            <th>Tagihan Produk</th>
            <th width="10">:</th>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <span>{{ number_format(collect($products)->sum('price'), 0, ',', '.') }}</span>
                </div>
            </td>
        </tr>
        <tr>
            <th>Biaya Services</th>
            <th width="10">:</th>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <span>{{ number_format($payment->service->fee ?? 0, 0, ',', '.') }}</span>
                </div>
            </td>
        </tr>
        <tr>
            <th>Biaya Admin</th>
            <th width="10">:</th>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <span>2.500</span>
                </div>
            </td>
        </tr>
        <tr style="border-top: 2px solid #dee2e6;">
            <th style="font-size: 18px;">Total</th>
            <th width="10">:</th>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <div class="h3 text-primary">
                        {{ number_format(collect($products)->sum('price') + ($payment->service->fee ?? 0) + 2500, 0, ',', '.') }}
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <th>Pembayaran Pelanggan</th>
            <th width="10">:</th>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <span> {{ number_format($payment->pay, 0, ',', '.') }}</span>
                </div>
            </td>
        </tr>
        <tr>
            <th>Kembalian</th>
            <th width="10">:</th>
            <td>
                <div class="d-flex justify-content-between">
                    <span>Rp</span>
                    <span> {{ number_format($payment->change, 0, ',', '.') }}</span>
                </div>
            </td>
        </tr>
    </table>
</div>
                            </div>
                        </div>
                        <hr>
                        
                        {{-- $products disediakan oleh controller --}}
                        
                        {{-- Detail Produk/Komponen --}}
                        @if(count($products) > 0)
                            <h4 style="margin-bottom: 5px;">Detail Produk/Komponen:</h4>
                            <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 14px;">
                                <thead>
                                    <tr>
                                        <th style="border-bottom: 1px solid #ccc;">No</th>
                                        <th style="border-bottom: 1px solid #ccc;">Produk/Komponen</th>
                                        <th style="border-bottom: 1px solid #ccc;">Harga</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($products as $i => $product)
                                        <tr>
                                            <td style="padding: 4px 8px;">{{ $i + 1 }}</td>
                                            <td style="padding: 4px 8px;">{{ $product['name'] }}</td>
                                            <td style="padding: 4px 8px;">Rp {{ number_format($product['price'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                        
                        <div class="d-flex justify-content-between">
                            @if (request()->query('reservation_id'))
                                <a href="{{ url('reservation/' . request()->query('reservation_id')) }}"
                                    class="btn btn-secondary">Kembali</a>
                            @else
                                <a href="{{ url('payment') }}" class="btn btn-secondary">Kembali</a>
                            @endif
                            <button class="btn btn-primary" id="btnPrint">
                                <i class="fas fa-print"></i> Cetak Nota
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Template untuk Dicetak (tersembunyi) --}}
    <div id="printSection" style="display: none;">
        <div class="print-container" style="width: 100%; max-width: 800px; margin: 0 auto; font-family: Arial, sans-serif;">
            <div style="text-align: center; margin-bottom: 20px;">
                <h2 style="margin-bottom: 5px;">NOTA PEMBAYARAN</h2>
                <p style="margin: 5px 0;">BENGKEL MOTOR CAK DHI</p>
                <p style="margin: 5px 0;">
                    Jl. Raya Kandangan Dusun Katerban No.03/02, Katreban, Pulorejo, Kec. Ngoro, Kabupaten Jombang<br>
                    Telp: 082334942493
                </p>
                <p style="margin: 5px 0;">No. Pembayaran: #{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</p>
                <p style="margin: 5px 0;">Tanggal: {{ date('d/m/Y H:i', strtotime($payment->created_at)) }}</p>
            </div>

            <hr style="border-top: 1px solid #ddd; margin: 15px 0;">

            <div style="overflow: hidden; margin-bottom: 15px;">
                <div style="float: left; width: 48%;">
                    <p style="font-weight: bold; margin-bottom: 5px;">Pelanggan</p>
                    <p style="margin: 5px 0;"><strong>{{ $payment->service->reservation->customer->name }}</strong></p>
                    <p style="margin: 5px 0; font-size: 14px;">No. HP/Telp: {{ $payment->service->reservation->customer->phone ?? '-' }}</p>
                    <p style="margin: 5px 0; font-size: 14px;">Alamat: {{ $payment->service->reservation->customer->address ?? '-' }}</p>
                </div>
                <div style="float: right; width: 48%;">
                    <p style="font-weight: bold; margin-bottom: 5px;">Kendaraan</p>
                    <p style="margin: 5px 0;"><strong>{{ $payment->service->reservation->vehicle->name }}</strong></p>
                    <p style="margin: 5px 0; font-size: 14px;">Nopol: {{ $payment->service->reservation->vehicle->plate_number }}</p>
                </div>
            </div>

            <hr style="border-top: 1px solid #ddd; margin: 15px 0;">

            <div style="overflow: hidden; margin-bottom: 15px;">
                <div style="float: left; width: 48%;">
                    <p style="margin: 5px 0;">ID Servis: #{{ str_pad($payment->service->id, 5, '0', STR_PAD_LEFT) }}</p>
                    <p style="margin: 5px 0;">Tgl. Servis: {{ date('d/m/Y', strtotime($payment->service->service_date)) }}</p>
                </div>
                <div style="float: right; width: 48%;">
                    <p style="margin: 5px 0;">ID Pembayaran: #{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</p>
                    <p style="margin: 5px 0;">Tgl. Bayar: {{ date('d/m/Y', strtotime($payment->created_at)) }}</p>
                </div>
            </div>

            {{-- Tambahkan Catatan/Garansi di Nota Cetak --}}
            @if($payment->service && $payment->service->note && $payment->service->note != '-')
                <hr style="border-top: 1px solid #ddd; margin: 15px 0;">
                <div style="margin-bottom: 15px; background-color: #f8f9fa; padding: 10px; border-left: 4px solid #17a2b8;">
                    <p style="font-weight: bold; margin-bottom: 5px; color: #17a2b8;">
                        <i class="fas fa-clipboard-list"></i> Catatan/Garansi Servis
                    </p>
                    <p style="margin: 0; font-size: 14px; color: #495057;">
                        {{ $payment->service->note }}
                    </p>
                </div>
            @endif

            <hr style="border-top: 1px solid #ddd; margin: 15px 0;">

            {{-- Detail Montir di Nota --}}
            <div style="overflow: hidden; margin-bottom: 15px;">
                <div style="float: left; width: 48%;">
                    <p style="font-weight: bold; margin-bottom: 5px;">Montir Utama</p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        @if ($payment->service && $payment->service->mechanic)
                            {{ $payment->service->mechanic->name }}
                        @else
                            Belum ditentukan
                        @endif
                    </p>
                </div>
                <div style="float: right; width: 48%;">
                    <p style="font-weight: bold; margin-bottom: 5px;">Total Montir</p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        @if ($payment->service)
                            {{ $payment->service->getTotalMechanicsCount() }} orang
                        @else
                            0 orang
                        @endif
                    </p>
                </div>
            </div>

            @if ($payment->service && $payment->service->additional_mechanics && count($payment->service->additional_mechanics) > 0)
                <div style="margin-bottom: 15px;">
                    <p style="font-weight: bold; margin-bottom: 5px;">Montir Tambahan</p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        @foreach ($payment->service->additional_mechanics as $index => $mechanic)
                            {{ $mechanic['name'] }}@if($index < count($payment->service->additional_mechanics) - 1), @endif
                        @endforeach
                    </p>
                </div>
            @endif

            <hr style="border-top: 1px solid #ddd; margin: 15px 0;">

           <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
    <tr>
        <td style="padding: 8px 0; width: 50%;"><strong>Tagihan Produk</strong></td>
        <td style="padding: 8px 0; width: 5%;">:</td>
        <td style="padding: 8px 0; text-align: right;">
            <span>Rp</span>
            <span>{{ number_format(collect($products)->sum('price'), 0, ',', '.') }}</span>
        </td>
    </tr>
    <tr>
        <td style="padding: 8px 0;"><strong>Biaya Services</strong></td>
        <td style="padding: 8px 0;">:</td>
        <td style="padding: 8px 0; text-align: right;">
            <span>Rp</span>
            <span>{{ number_format($payment->service->fee ?? 0, 0, ',', '.') }}</span>
        </td>
    </tr>
    {{-- Tambah baris Biaya Admin --}}
    <tr>
        <td style="padding: 8px 0;"><strong>Biaya Admin</strong></td>
        <td style="padding: 8px 0;">:</td>
        <td style="padding: 8px 0; text-align: right;">
            <span>Rp</span>
            <span>2.500</span>
        </td>
    </tr>
    <tr style="border-top: 2px solid #333; border-bottom: 2px solid #333;">
        <td style="padding: 8px 0;"><strong style="font-size: 16px;">Total</strong></td>
        <td style="padding: 8px 0;">:</td>
        <td style="padding: 8px 0; text-align: right;">
            <span>Rp</span>
            {{-- Update total dengan menambah 2500 --}}
            <span style="font-size: 20px; font-weight: bold;">{{ number_format(collect($products)->sum('price') + ($payment->service->fee ?? 0) + 2500, 0, ',', '.') }}</span>
        </td>
    </tr>
    <tr>
        <td style="padding: 8px 0;"><strong>Pembayaran Pelanggan</strong></td>
        <td style="padding: 8px 0;">:</td>
        <td style="padding: 8px 0; text-align: right;">
            <span>Rp</span>
            <span>{{ number_format($payment->pay, 0, ',', '.') }}</span>
        </td>
    </tr>
    <tr>
        <td style="padding: 8px 0;"><strong>Kembalian</strong></td>
        <td style="padding: 8px 0;">:</td>
        <td style="padding: 8px 0; text-align: right;">
            <span>Rp</span>
            <span>{{ number_format($payment->change, 0, ',', '.') }}</span>
        </td>
    </tr>
</table>

            {{-- Detail Produk/Komponen di Nota --}}
            @if(count($products) > 0)
                <div style="margin-bottom: 15px;">
                    <p style="font-weight: bold; margin-bottom: 5px;">Detail Produk/Komponen</p>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                        <thead>
                            <tr>
                                <th style="text-align: left; padding: 8px;">No</th>
                                <th style="text-align: left; padding: 8px;">Produk/Komponen</th>
                                <th style="text-align: right; padding: 8px;">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $i => $product)
                                <tr>
                                    <td style="padding: 8px;">{{ $i + 1 }}</td>
                                    <td style="padding: 8px;">{{ $product['name'] }}</td>
                                    <td style="padding: 8px; text-align: right;">Rp {{ number_format($product['price'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div style="text-align: center; margin-top: 40px;">
                <p style="margin: 5px 0;">Terima kasih atas kepercayaan Anda</p>
                <p style="margin: 5px 0;">Silahkan datang kembali</p>
            </div>
        </div>
    </div>

    <style>
        @media print {
            /* Sembunyikan semua elemen */
            body * {
                visibility: hidden;
                display: none;
            }

            /* Reset untuk kontainer cetak */
            body, html {
                margin: 0;
                padding: 0;
                background-color: white;
                width: 100%;
                height: auto;
            }

            /* Tampilkan hanya bagian yang ingin dicetak */
            #printSection, #printSection * {
                visibility: visible !important;
                display: block !important;
            }

            /* Posisikan printSection agar mengisi seluruh halaman cetak */
            #printSection {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                padding: 20px !important;
                margin: 0 !important;
                background-color: white !important;
            }

            /* Hapus semua bayangan dan border */
            #printSection .card,
            #printSection .card-body {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            /* Sembunyikan elemen UI yang tidak perlu */
            .navbar,
            .footer,
            #app nav,
            #btnPrint,
            .btn,
            .sidebar,
            .main-header,
            .main-sidebar {
                display: none !important;
                visibility: hidden !important;
            }
        }
    </style>

    <script>
        // Fungsi untuk mencetak hanya bagian tertentu
        function printNota() {
            // Simpan state sebelumnya
            const originalContents = document.body.innerHTML;

            // Ambil isi dari printSection
            const printContents = document.getElementById('printSection').innerHTML;

            // Ganti isi body dengan konten yang akan dicetak
            document.body.innerHTML = '<div id="printOnly">' + printContents + '</div>';

            // Trigger print dialog
            window.print();

            // Pulihkan body ke keadaan semula
            document.body.innerHTML = originalContents;

            // Rebind event listeners karena DOM telah diganti
            setupPrintHandlers();

            return true;
        }

        // Setup event listeners
        function setupPrintHandlers() {
            document.addEventListener("DOMContentLoaded", function() {
                // Cek apakah elemen btnPrint ada
                var btnPrint = document.getElementById('btnPrint');
                if (btnPrint) {
                    btnPrint.addEventListener('click', function(e) {
                        e.preventDefault();
                        printNota();
                    });
                } else {
                    console.error("Tombol print tidak ditemukan!");
                }
            });

            // Cara alternatif jika jQuery tersedia di aplikasi Anda
            if (typeof jQuery !== 'undefined') {
                jQuery(document).ready(function($) {
                    $("#btnPrint").on('click', function(e) {
                        e.preventDefault();
                        printNota();
                    });
                });
            }
        }

        // Initialize
        setupPrintHandlers();

        // Jika DOM sudah siap, langsung setup handler
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setupPrintHandlers();
        }
    </script>

@endsection