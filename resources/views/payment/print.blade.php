<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }} - {{ $type === 'daily' ? date('d-m-Y', strtotime($dateRange)) : date('m-Y', strtotime($dateRange . '-01')) }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            font-size: 11px;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .header h2 {
            margin: 0;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .company-address {
            font-size: 12px;
            margin-bottom: 5px;
        }
        .report-title {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .mechanic-info {
            font-size: 10px;
        }
        .mechanic-main {
            font-weight: bold;
            color: #0066cc;
        }
        .mechanic-additional {
            color: #666;
            font-style: italic;
        }
        .note-info {
            font-size: 10px;
            color: #d9534f;
            font-style: italic;
            background-color: #f8f9fa;
            padding: 2px 4px;
            border-radius: 3px;
            border-left: 3px solid #d9534f;
        }
        .note-empty {
            color: #999;
            text-align: center;
        }
        .summary {
            font-weight: bold;
            margin-top: 20px;
            font-size: 14px;
        }
        .footer {
            margin-top: 30px;
            text-align: right;
        }
        .date-range {
            background-color: #f8f9fa;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: bold;
        }
        .notes-summary {
            margin-top: 20px;
            background-color: #f8f9fa;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        .notes-summary h4 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #495057;
            font-size: 12px;
            font-weight: bold;
        }
        .note-item {
            margin-bottom: 8px;
            padding: 5px;
            background-color: white;
            border-left: 3px solid #17a2b8;
            font-size: 10px;
        }
        .note-service-id {
            font-weight: bold;
            color: #17a2b8;
        }
        @media print {
            @page {
                size: landscape;
                margin: 1cm;
            }
            body {
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="company-name">BENGKEL MOTOR CAK DHI</div>
        <div class="company-address">Jl. Raya Kandangan Dusun Katerban No.03/02, Katreban, Pulorejo, Kec. Ngoro, Kabupaten Jombang</div>
        <div class="company-address">Telp: 082334942493</div>
    </div>
    
    <div class="report-title">{{ $reportTitle }}</div>
    
    <div class="date-range">
        @if($type === 'daily')
            TANGGAL: {{ date('d/m/Y', strtotime($dateRange)) }}
        @else
            BULAN: {{ date('F Y', strtotime($dateRange . '-01')) }}
        @endif
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 7%;">ID Servis</th>
                <th style="width: 10%;">Tagihan</th>
                <th style="width: 10%;">Pembayaran</th>
                <th style="width: 10%;">Kembalian</th>
                <th style="width: 18%;">Detail Montir</th>
                <th style="width: 20%;">Catatan/Garansi</th>
                <th style="width: 12%;">Penanggung Jawab</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 20%;">Produk/Komponen</th> <!-- Tambahkan kolom ini -->
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $i => $item)
                @php
                    $reservation = $item->service->reservation ?? null;
                    $packageDetail = $reservation ? $reservation->package_detail : null;
                    if (is_string($packageDetail)) {
                        $packageDetail = json_decode($packageDetail, true);
                        if (is_string($packageDetail)) {
                            $packageDetail = json_decode($packageDetail, true);
                        }
                    }
                    $products = isset($packageDetail['products']) && is_array($packageDetail['products']) ? $packageDetail['products'] : [];
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="text-center">#{{ str_pad($item->service->id, 5, '0', STR_PAD_LEFT) }}</td>
                    <td class="text-right">Rp {{ number_format($item->bill, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->pay, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->change, 0, ',', '.') }}</td>
                    <td class="mechanic-info">
                        @if ($item->service && $item->service->mechanic)
                            <div class="mechanic-main">
                                Utama: {{ $item->service->mechanic->name }}
                            </div>
                        @else
                            <div class="mechanic-main">
                                Utama: Belum ditentukan
                            </div>
                        @endif
                        
                        @if ($item->service && $item->service->additional_mechanics && count($item->service->additional_mechanics) > 0)
                            <div class="mechanic-additional">
                                Tambahan:<br>
                                @foreach ($item->service->additional_mechanics as $mechanic)
                                    • {{ $mechanic['name'] }}<br>
                                @endforeach
                            </div>
                        @endif
                        
                        @if ($item->service)
                            <small style="color: #999;">
                                Total: {{ $item->service->getTotalMechanicsCount() }} orang
                            </small>
                        @endif
                    </td>
                    <td>
                        @if($item->service && $item->service->note && $item->service->note != '-')
                            <div class="note-info">
                                <strong>Catatan:</strong><br>
                                {{ $item->service->note }}
                            </div>
                        @else
                            <div class="note-empty">-</div>
                        @endif
                    </td>
                    <td>{{ $item->admin->name }}</td>
                    <td class="text-center">{{ date('d/m/Y H:i', strtotime($item->created_at)) }}</td>
                    <td>
                        @if(count($products) > 0)
                            <ul style="padding-left: 15px; margin: 0;">
                                @foreach ($products as $product)
                                    <li>{{ $product['name'] }} <span style="float:right;">Rp {{ number_format($product['price'], 0, ',', '.') }}</span></li>
                                @endforeach
                            </ul>
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 20px; font-style: italic; color: #666;">
                        Tidak ada data pembayaran pada periode ini
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <div style="border-top: 2px solid #000; padding-top: 10px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span>Total Pendapatan:</span>
                <span>Rp {{ number_format($totalIncome, 0, ',', '.') }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span>Total Transaksi:</span>
                <span>{{ count($payments) }} transaksi</span>
            </div>
            @if($type === 'monthly' && count($payments) > 0)
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                    <span>Rata-rata per Hari:</span>
                    <span>Rp {{ number_format($totalIncome / date('t', strtotime($dateRange . '-01')), 0, ',', '.') }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Ringkasan Catatan/Garansi --}}
    @php
        $servicesWithNotes = $payments->filter(function($payment) {
            return $payment->service && $payment->service->note && $payment->service->note != '-';
        });
    @endphp

    @if($servicesWithNotes->count() > 0)
        <div class="notes-summary">
            <h4><i class="fas fa-clipboard-list"></i> RINGKASAN CATATAN/GARANSI SERVIS</h4>
            @foreach($servicesWithNotes as $payment)
                <div class="note-item">
                    <span class="note-service-id">Servis #{{ str_pad($payment->service->id, 5, '0', STR_PAD_LEFT) }}</span>
                    - {{ $payment->service->note }}
                </div>
            @endforeach
            <div style="margin-top: 10px; font-size: 10px; color: #666; font-style: italic;">
                Total servis dengan catatan/garansi: {{ $servicesWithNotes->count() }} dari {{ count($payments) }} transaksi
            </div>
        </div>
    @endif

    <div class="footer">
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
        <p>Dicetak oleh: {{ auth()->user()->name }}</p>
        <p>Jenis Laporan: {{ $type === 'daily' ? 'Harian' : 'Bulanan' }}</p>
        <br><br>
        <p>(_______________________)</p>
        <p>Manager</p>
    </div>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>

</body>
</html>