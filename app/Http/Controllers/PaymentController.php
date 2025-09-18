<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Payment::with(['service', 'admin']);

        // Filter tanggal jika ada
        if ($request->has('filter_date')) {
            $query->whereDate('created_at', $request->filter_date);
        }

        // Ambil data dengan pagination
        $data['payments'] = $query->latest()->paginate(5);

        return view('payment.index', $data);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        // dd($request->all());

        $data['services'] = Service::all();

        if ($request->has('reservation_id')) {
            $data['reservation'] = Reservation::where('id', $request->reservation_id)->with(['customer', 'service', 'package'])->first();

            if ($data['reservation']->service->status != 'Finish') {
                $update['service_date'] = date("Y-m-d");
                $update['mechanic_id'] = $request->mechanic_id;
                $update['fee'] = $request->service_fee;
                $update['note'] = $request->note;
                $update['next_service_date'] = $request->next_service_date;
                $updated = Service::where('reservation_id', $request->reservation_id)->update($update);
                if ($updated) {
                    $data['reservation'] = Reservation::where('id', $request->reservation_id)->with(['customer', 'service', 'package'])->first();
                }
            }

            if ($data['reservation']) {
                $data['vehicle'] = Vehicle::where('id', $data['reservation']->vehicle_id)->first();
            } else {
                return redirect('home');
            }
        }

        return view('payment.create', $data);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // dd($request->all());

        $request->validate([
            'service_id' => 'required',
            'pay' => 'required',
            'method' => 'required',
        ]);
        
        $data = $request->except('_token');
        $data['admin_id'] = $request->user()->id;
        $data['note'] = "-";
        
        // Tambahkan biaya admin 2500 ke bill jika belum termasuk
        if (isset($data['bill']) && is_numeric($data['bill'])) {
            $data['bill'] = $data['bill'] + 2500; // Tambah biaya admin
        }
        
        // dd($data);

        $redirect = 'payment';
        DB::beginTransaction();
        try {
            Payment::create($data);
            if ($request->has('service_id')) {
                Service::where('id', $request->service_id)->update(['status' => 'Finish']);
                $redirect = 'reservation';
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        return redirect($redirect)->with('flash-success', 'Pembayaran berhasil disimpan!');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Payment  $payment
     * @return \Illuminate\Http\Response
     */
public function show(Request $request, Payment $payment)
{
    $data['payment'] = Payment::where('id', $payment->id)
        ->with([
            'service.reservation.customer',
            'service.reservation.vehicle',
            'service.reservation.package',
            'service.reservation.service',
            'service.mechanic',
            'admin'
        ])->first();

    // Ambil products dari package_detail JSON
    $data['products'] = [];
    
    if ($data['payment']->service && $data['payment']->service->reservation) {
        $packageDetail = $data['payment']->service->reservation->package_detail;
        
        if (!empty($packageDetail)) {
            // Jika package_detail adalah string JSON, decode dulu
            $packageDetailArray = is_string($packageDetail) 
                ? json_decode($packageDetail, true) 
                : $packageDetail;
            
            // Ambil array products dari dalam package_detail
            if (isset($packageDetailArray['products']) && is_array($packageDetailArray['products'])) {
                $data['products'] = $packageDetailArray['products'];
            }
        }
    }

    return view('payment.show', $data);
}
    /**
     * Print report based on type (daily or monthly)
     */
    public function print(Request $request)
    {
        $type = $request->type ?? 'daily';
        $payments = collect();
        $totalIncome = 0;
        $dateRange = '';
        $reportTitle = '';

        if ($type === 'daily') {
            // Cetak Harian
            $date = $request->date ?? date('Y-m-d');
            
            $payments = Payment::with(['service', 'admin'])
                ->whereDate('created_at', $date)
                ->orderBy('created_at', 'desc')
                ->get();
            
            $totalIncome = $payments->sum('bill');
            $dateRange = $date;
            $reportTitle = 'REKAP PENDAPATAN HARIAN';
            
        } elseif ($type === 'monthly') {
            // Cetak Bulanan
            $month = $request->month ?? date('Y-m');
            $startDate = Carbon::parse($month . '-01')->startOfMonth();
            $endDate = Carbon::parse($month . '-01')->endOfMonth();
            
            $payments = Payment::with(['service', 'admin'])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->orderBy('created_at', 'desc')
                ->get();
            
            $totalIncome = $payments->sum('bill');
            $dateRange = $month;
            $reportTitle = 'REKAP PENDAPATAN BULANAN';
        }

        return view('payment.print', compact('payments', 'totalIncome', 'dateRange', 'reportTitle', 'type'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Payment  $payment
     * @return \Illuminate\Http\Response
     */
    public function edit(Payment $payment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Payment  $payment
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Payment $payment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Payment  $payment
     * @return \Illuminate\Http\Response
     */
    public function destroy(Payment $payment)
    {
        //
    }
}