<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Reservasi {{ $monthName }} {{ $year }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
        }
        
        .header h2 {
            margin: 5px 0;
            font-size: 16px;
            color: #666;
        }
        
        .summary {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        
        .summary-item {
            text-align: center;
            flex: 1;
        }
        
        .summary-item h3 {
            margin: 0;
            font-size: 24px;
            color: #007bff;
        }
        
        .summary-item p {
            margin: 5px 0 0 0;
            font-size: 11px;
            color: #666;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 10px;
        }
        
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .status-badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }
        
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .status-progress {
            background-color: #17a2b8;
            color: #fff;
        }
        
        .status-finish {
            background-color: #28a745;
            color: #fff;
        }
        
        .status-selesai {
            background-color: #ff04b4;
            color: #fff;
        }
        
        .footer {
            margin-top: 30px;
            text-align: right;
            font-size: 11px;
        }
        
        .no-data {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 20px;
        }
        
        .financial-summary {
            margin-top: 20px;
            font-weight: bold;
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
        }
        
        .status-legend {
            margin-top: 10px;
            font-size: 11px;
        }
        
        .status-box {
            display: inline-block;
            width: 10px;
            height: 10px;
            margin-right: 5px;
        }
        
        .status-waiting {
            background-color: #ffc107;
        }
        
        .status-process {
            background-color: #17a2b8;
        }
        
        .status-finish {
            background-color: #28a745;
        }
        
        .status-selesai {
            background-color: #ff04b4;
        }
        
        @media print {
            body {
                margin: 0;
            }
            
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>BENGKEL MOTOR CAK DHI</h1>
        <p>Jl. Raya Kandangan Dusun Katerban No.03/02, Katreban, Pulorejo, Kec. Ngoro, Kabupaten Jombang</p>
        <p>Telp: 082334942493</p>
        <h2>LAPORAN RESERVASI BULANAN - {{ strtoupper($monthName) }} {{ $year }}</h2>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>

    @php
        // Perhitungan keuangan yang tepat seperti pada daily report
        $totalAmount = 0;
        $countWaiting = 0;
        $countProcess = 0;
        $countFinish = 0;
        $countSelesai = 0;
        $completedServicesCount = 0;
    @endphp

    @if($reservations->count() > 0)
        <table>
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="8%">Tanggal</th>
                    <th width="12%">Pelanggan</th>
                    <th width="10%">No. HP</th>
                    <th width="12%">Kendaraan</th>
                    <th width="15%">Keluhan</th>
                    <th width="12%">Paket/Layanan</th>
                    <th width="10%">Montir</th>
                    <th width="8%">Status</th>
                    <th width="9%">Harga Paket</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reservations as $index => $reservation)
                    @php
                        // Perhitungan harga yang sama seperti daily report
                        $price = 0;
                        $packageName = '-';
                        
                        // Cek apakah ada package_detail (untuk sistem baru)
                        if ($reservation->package_detail) {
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
                            
                            if (isset($packageDetail['products']) && is_array($packageDetail['products'])) {
                                $price = collect($packageDetail['products'])->sum('price');
                            }
                            
                            $packageName = $packageDetail['package_name'] ?? '-';
                        } 
                        // Fallback untuk data lama dengan package relation
                        elseif ($reservation->package) {
                            $packageName = $reservation->package->name;
                            if ($reservation->package->products) {
                                $price = $reservation->package->products->sum('price');
                            }
                        }
                        
                        $totalAmount += $price;

                        // Hitung status dengan null check
                        if ($reservation->service) {
                            if ($reservation->service->status == 'Pending') {
                                $countWaiting++;
                            } elseif ($reservation->service->status == 'Process') {
                                $countProcess++;
                            } elseif ($reservation->service->status == 'Finish') {
                                $countFinish++;
                                $completedServicesCount++;
                            } elseif ($reservation->service->status == 'Selesai') {
                                $countSelesai++;
                                $completedServicesCount++;
                            }
                        } else {
                            $countWaiting++; // Default jika service null
                        }
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td>
                            {{ date('d/m/Y', strtotime($reservation->reservation_date)) }}<br>
                            <small>{{ date('H:i', strtotime($reservation->reservation_time)) }}</small>
                        </td>
                        <td>{{ $reservation->customer ? $reservation->customer->name : '-' }}</td>
                        <td>{{ $reservation->customer ? $reservation->customer->phone : '-' }}</td>
                        <td>
                            {{ $reservation->vehicle ? $reservation->vehicle->name : '-' }}<br>
                            <small><strong>{{ $reservation->vehicle ? $reservation->vehicle->plate_number : '-' }}</strong></small>
                        </td>
                        <td>{{ $reservation->vehicle_complaint ? substr($reservation->vehicle_complaint, 0, 50) . (strlen($reservation->vehicle_complaint) > 50 ? '...' : '') : '-' }}</td>
                        <td>{{ $packageName }}</td>
                        <td>
                            @if ($reservation->service && $reservation->service->mechanic)
                                {{ $reservation->service->mechanic->name }}
                                @if ($reservation->service->additional_mechanics && count($reservation->service->additional_mechanics) > 0)
                                    <br><small>+{{ count($reservation->service->additional_mechanics) }} lainnya</small>
                                @endif
                            @else
                                <span style="color: #999;">Belum ditentukan</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $statusClass = 'status-pending';
                                $statusText = 'Menunggu';
                                
                                if ($reservation->service && $reservation->service->status) {
                                    if ($reservation->service->status == 'Process') {
                                        $statusClass = 'status-progress';
                                        $statusText = 'Proses';
                                    } elseif ($reservation->service->status == 'Selesai') {
                                        $statusClass = 'status-selesai';
                                        $statusText = 'Selesai';
                                    } elseif ($reservation->service->status == 'Finish') {
                                        $statusClass = 'status-finish';
                                        $statusText = 'Finish';
                                    }
                                }
                            @endphp
                            <span class="status-badge {{ $statusClass }}">{{ $statusText }}</span>
                        </td>
                        <td style="text-align: right;">Rp {{ number_format($price, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Ringkasan Keuangan -->
        <div class="financial-summary">
            <p>Jumlah Reservasi: {{ count($reservations) }}</p>
            <p>Total Nilai Reservasi: Rp {{ number_format($totalAmount, 0, ',', '.') }}</p>
            <p>Layanan Selesai: {{ $completedServicesCount }} dari {{ count($reservations) }} reservasi</p>
            <p>Tingkat Penyelesaian: {{ count($reservations) > 0 ? round(($completedServicesCount / count($reservations)) * 100, 1) : 0 }}%</p>
        </div>

        <!-- Status Legend -->
        <div class="status-legend">
            Status Reservasi:
            <span class="status-box status-waiting"></span> Menunggu ({{ $countWaiting }}) |
            <span class="status-box status-process"></span> Proses ({{ $countProcess }}) |
            <span class="status-box status-selesai"></span> Servis Selesai ({{ $countSelesai }}) |
            <span class="status-box status-finish"></span> Pembayaran Selesai ({{ $countFinish }})
        </div>

    @else
        <div class="no-data">
            <p>Tidak ada data reservasi untuk bulan {{ $monthName }} {{ $year }}</p>
        </div>
    @endif

    <div class="footer">
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
        <p>Oleh: {{ auth()->user()->name }}</p>
        <br><br>
        <p>( ________________________ )</p>
        <p>Manager</p>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>