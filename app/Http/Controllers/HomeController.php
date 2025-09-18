<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
public function index(Request $request)
{
    $today = Carbon::today();
    
    $data['totalSalesToday'] = Payment::whereDate('created_at', $today)->sum('bill');

    $bulan_filter = $request->has('bulan') ?  $request->bulan : null;
    $tahun_filter = $request->has('tahun') ? $request->tahun : date("Y");
    $data['bulan_filter'] = $bulan_filter;
    $data['tahun_filter'] = $tahun_filter;

    $list_bulan = DB::table('months')->get();

    // Jika filter bulan aktif, tampilkan data mingguan
    if ($bulan_filter) {
        // Data mingguan untuk grafik
        $data = $this->getWeeklyData($data, $bulan_filter, $tahun_filter);
        
        // Rincian detail mingguan
        $data['detailBreakdown'] = $this->getWeeklyServiceBreakdown($bulan_filter, $tahun_filter);
        
        // DEBUG: Tambahkan info debugging sementara
        $data['debugInfo'] = [
            'mode' => 'weekly',
            'total_services' => DB::table('services')->count(),
            'total_reservations' => DB::table('reservations')->count(),
            'sample_package_details' => DB::table('reservations')
                ->select('package_detail')
                ->whereNotNull('package_detail')
                ->limit(3)
                ->get()
                ->map(function($item) {
                    return json_decode($item->package_detail, true);
                }),
        ];
    } else {
        // Jika tidak ada filter bulan, grafik tampilkan data BULANAN (Jan-Dec)
        $data = $this->getMonthlyData($data, $tahun_filter);
        
        // Tapi rincian detail tetap 7 hari terakhir
        $data['detailBreakdown'] = $this->getDailyServiceBreakdown();
        
        // DEBUG: Info untuk mode bulanan
        $data['debugInfo'] = [
            'mode' => 'monthly_chart_daily_detail',
            'total_services' => DB::table('services')->count(),
            'sample_package_details' => DB::table('reservations')
                ->select('package_detail')
                ->whereNotNull('package_detail')
                ->limit(3)
                ->get()
                ->map(function($item) {
                    return json_decode($item->package_detail, true);
                }),
        ];
    }

    // Dropdown & chart
    $data['months'] = $list_bulan;
    $data['years'] = DB::table('reservations')->selectRaw('YEAR(reservation_date) as year')->groupBy('year')->get();

    // Totals
    $data['tot_paket'] = Package::count();
    $data['tot_customer'] = Customer::count();
    $data['tot_pendapatan'] = Payment::sum('bill');

    // Tambahan total servis selesai
    $data['totalServisSelesai'] = Service::whereIn('status', ['Selesai','Finish'])->count();

    // Chart penjualan 7 hari (tetap untuk daily sales chart)
    $labels = [];
    $salesData = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = Carbon::today()->subDays($i);
        $labels[] = $date->format('d M');
        $salesData[] = Payment::whereDate('created_at', $date)->sum('bill');
    }
    $data['labels'] = json_encode($labels);
    $data['salesData'] = json_encode($salesData);

    // Progress (tetap daily)
    $totalServicesToday = DB::table('services')->whereDate('service_date', $today)->count();
    $finishedServicesToday = DB::table('services')
        ->whereDate('service_date', $today)
        ->whereIn('status', ['Selesai', 'Finish'])
        ->count();
    $progress = $totalServicesToday > 0 ? round(($finishedServicesToday / $totalServicesToday) * 100) : 0;
    $data['progress_selesai'] = $progress;

    $processToday = DB::table('services')
        ->whereDate('service_date', $today)
        ->whereIn('status', ['Pending', 'Process'])
        ->count();
    $progress_process = $totalServicesToday > 0 ? round(($processToday / $totalServicesToday) * 100) : 0;
    $data['progress_process'] = $progress_process;

    return view('home', $data);
}
// Tambahkan method ini ke dalam HomeController

private function getMonthlyData($data, $tahun_filter)
{
    // Data bulanan untuk tahun yang dipilih
    $months = [];
    $reservasiData = [];
    $servisData = [];
    
    for ($month = 1; $month <= 12; $month++) {
        $monthName = Carbon::create($tahun_filter, $month, 1)->format('M');
        $months[] = $monthName;
        
        // Hitung reservasi per bulan
        $reservasiCount = DB::table('reservations')
            ->whereYear('reservation_date', $tahun_filter)
            ->whereMonth('reservation_date', $month)
            ->count();
        $reservasiData[] = $reservasiCount;
        
        // Hitung servis selesai per bulan
        $servisCount = DB::table('services')
            ->whereYear('service_date', $tahun_filter)
            ->whereMonth('service_date', $month)
            ->whereIn('status', ['Selesai', 'Finish'])
            ->count();
        $servisData[] = $servisCount;
    }
    
    $data['bulan'] = json_encode($months);
    $data['reservasi'] = json_encode($reservasiData);
    $data['servis'] = json_encode($servisData);
    
    return $data;
}
    private function getWeeklyData($data, $bulan_filter, $tahun_filter)
    {
        // Membuat array untuk 4 minggu dalam bulan
        $weeks = [];
        $reservasiData = [];
        $servisData = [];
        
        $startOfMonth = Carbon::create($tahun_filter, $bulan_filter, 1);
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        
        // Bagi bulan menjadi 4 minggu
        for ($week = 1; $week <= 4; $week++) {
            $weekStart = $startOfMonth->copy()->addWeeks($week - 1);
            $weekEnd = $weekStart->copy()->addDays(6);
            
            // Pastikan tidak melewati akhir bulan
            if ($weekEnd->gt($endOfMonth)) {
                $weekEnd = $endOfMonth->copy();
            }
            
            $weeks[] = "Minggu " . $week;
            
            // Hitung reservasi per minggu
            $reservasiCount = DB::table('reservations')
                ->whereBetween('reservation_date', [$weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')])
                ->count();
            $reservasiData[] = $reservasiCount;
            
            // Hitung servis selesai per minggu
            $servisCount = DB::table('services')
                ->whereBetween('service_date', [$weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')])
                ->whereIn('status', ['Selesai', 'Finish'])
                ->count();
            $servisData[] = $servisCount;
        }
        
        $data['bulan'] = json_encode($weeks);
        $data['reservasi'] = json_encode($reservasiData);
        $data['servis'] = json_encode($servisData);
        
        return $data;
    }

    private function getDailyData($data)
    {
        // Data harian untuk 30 hari terakhir
        $days = [];
        $reservasiData = [];
        $servisData = [];
        
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $days[] = $date->format('d M');
            
            // Hitung reservasi per hari
            $reservasiCount = DB::table('reservations')
                ->whereDate('reservation_date', $date)
                ->count();
            $reservasiData[] = $reservasiCount;
            
            // Hitung servis selesai per hari
            $servisCount = DB::table('services')
                ->whereDate('service_date', $date)
                ->whereIn('status', ['Selesai', 'Finish'])
                ->count();
            $servisData[] = $servisCount;
        }
        
        $data['bulan'] = json_encode($days);
        $data['reservasi'] = json_encode($reservasiData);
        $data['servis'] = json_encode($servisData);
        
        return $data;
    }
private function getWeeklyServiceBreakdown($bulan_filter, $tahun_filter)
{
    $breakdown = [];
    $startOfMonth = Carbon::create($tahun_filter, $bulan_filter, 1);
    $endOfMonth = $startOfMonth->copy()->endOfMonth();
    
    for ($week = 1; $week <= 4; $week++) {
        $weekStart = $startOfMonth->copy()->addWeeks($week - 1);
        $weekEnd = $weekStart->copy()->addDays(6);
        
        if ($weekEnd->gt($endOfMonth)) {
            $weekEnd = $endOfMonth->copy();
        }
        
        // Gunakan logika yang sama seperti getDailyServiceBreakdown
        $serviceTypes = ['ringan', 'sedang', 'berat'];
        $serviceNames = ['Ringan', 'Sedang', 'Berat'];
        
        $weekData = [
            'period' => "Minggu " . $week,
            'date_range' => $weekStart->format('d M') . " - " . $weekEnd->format('d M'),
            'services' => []
        ];
        
        foreach ($serviceTypes as $index => $type) {
            $typeName = $serviceNames[$index];
            
            // Servis selesai - menggunakan JSON_EXTRACT untuk membaca service_category
            $finished = DB::table('services')
                ->join('reservations', 'services.reservation_id', '=', 'reservations.id')
                ->whereBetween('services.service_date', [$weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')])
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(reservations.package_detail, '$.service_category')) = ?", [$type])
                ->whereIn('services.status', ['Selesai', 'Finish'])
                ->count();
            
            // Servis belum selesai
            $pending = DB::table('services')
                ->join('reservations', 'services.reservation_id', '=', 'reservations.id')
                ->whereBetween('services.service_date', [$weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')])
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(reservations.package_detail, '$.service_category')) = ?", [$type])
                ->whereIn('services.status', ['Pending', 'Process'])
                ->count();
            
            $weekData['services'][$typeName] = [
                'finished' => $finished,
                'pending' => $pending,
                'total' => $finished + $pending
            ];
        }
        
        $breakdown[] = $weekData;
    }
    
    return $breakdown;
}
    private function getDailyServiceBreakdown()
    {
        $breakdown = [];
        
        // Ambil data 7 hari terakhir
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $serviceTypes = ['ringan', 'sedang', 'berat'];
            $serviceNames = ['Ringan', 'Sedang', 'Berat'];
            
            $dayData = [
                'period' => $date->format('l'),
                'date_range' => $date->format('d M Y'),
                'services' => []
            ];
            
            foreach ($serviceTypes as $index => $type) {
                $typeName = $serviceNames[$index];
                
                // Servis selesai - menggunakan JSON_EXTRACT untuk membaca service_category
                $finished = DB::table('services')
                    ->join('reservations', 'services.reservation_id', '=', 'reservations.id')
                    ->whereDate('services.service_date', $date)
                    ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(reservations.package_detail, '$.service_category')) = ?", [$type])
                    ->whereIn('services.status', ['Selesai', 'Finish'])
                    ->count();
                
                // Servis belum selesai
                $pending = DB::table('services')
                    ->join('reservations', 'services.reservation_id', '=', 'reservations.id')
                    ->whereDate('services.service_date', $date)
                    ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(reservations.package_detail, '$.service_category')) = ?", [$type])
                    ->whereIn('services.status', ['Pending', 'Process'])
                    ->count();
                
                $dayData['services'][$typeName] = [
                    'finished' => $finished,
                    'pending' => $pending,
                    'total' => $finished + $pending
                ];
            }
            
            $breakdown[] = $dayData;
        }
        
        return $breakdown;
    }
}