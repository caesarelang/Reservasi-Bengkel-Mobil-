<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\Package;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\Vehicle;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ReservationController extends Controller
{
    protected $whatsappService;

    public function __construct(WhatsAppService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data['reservation'] = Reservation::with([
            'customer', 'package.products', 'service.mechanic', 'service.payment', 'vehicle'
        ]);

        if ($request->has('filter_date')) {
            $filterDate = $request->filter_date;
            $data['reservation'] = $data['reservation']->whereDate('reservation_date', $filterDate);
        }

        $data['reservation'] = $data['reservation']->latest()->paginate(5);

        return view('reservation.index', $data);
    }

    /**
     * Update service status
     */
    public function update_status(Request $request, Service $service)
    {
        try {
            $reservation = $service->reservation;

            // Validate input
            $request->validate([
                'status' => 'required|in:Pending,Process,Finish',
            ]);

            $oldStatus = $service->status;
            $newStatus = $request->status;

            // Update service status
            $service->status = $newStatus;

            // If status is Process, set start time
            if ($newStatus == 'Process') {
                $service->start_time = now();
            }

            // If status is Finish, set completion time and service date
            if ($newStatus == 'Finish') {
                $service->end_time = now();
                $service->service_date = now()->toDateString();
            }

            $service->save();

            // KIRIM NOTIFIKASI WHATSAPP berdasarkan perubahan status
            $this->sendWhatsAppStatusNotification($reservation, $oldStatus, $newStatus);

            // Set success message
            session()->flash('flash-success', 'Status servis berhasil diubah ke ' . $newStatus);

            // Redirect based on the ref parameter
            if ($request->ref == 'reservation') {
                if ($newStatus == 'Process') {
                    return redirect()->route('reservation.show', $reservation->id);
                }
                return redirect()->route('reservation.index');
            }

            return redirect()->back();

        } catch (\Exception $e) {
            session()->flash('flash-danger', 'Gagal mengubah status: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Kirim notifikasi WhatsApp berdasarkan perubahan status
     */
    private function sendWhatsAppStatusNotification($reservation, $oldStatus, $newStatus)
    {
        try {
            // Pastikan customer memiliki nomor telepon
            if (!$reservation->customer || !$reservation->customer->phone) {
                \Log::warning('Customer tidak memiliki nomor telepon untuk notifikasi WhatsApp', [
                    'reservation_id' => $reservation->id
                ]);
                return;
            }

            // Kirim notifikasi hanya jika ada perubahan status yang signifikan
            if ($oldStatus !== $newStatus) {
                switch ($newStatus) {
                    case 'Process':
                        $result = $this->whatsappService->sendProcessNotification($reservation);
                        break;
                    
                    case 'Finish':
                        $result = $this->whatsappService->sendFinishNotification($reservation);
                        break;
                    
                    default:
                        // Tidak kirim notifikasi untuk status Pending
                        return;
                }

                if ($result['success']) {
                    \Log::info('WhatsApp notification sent successfully', [
                        'reservation_id' => $reservation->id,
                        'customer_phone' => $reservation->customer->phone,
                        'status' => $newStatus
                    ]);
                } else {
                    \Log::error('Failed to send WhatsApp notification', [
                        'reservation_id' => $reservation->id,
                        'error' => $result['error']
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error sending WhatsApp notification: ' . $e->getMessage(), [
                'reservation_id' => $reservation->id
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data['mechanics'] = Mechanic::all();
        $data['packages'] = Package::with('products')->get();
        $data['customers'] = Customer::with('vehicles')->get();
$data['products'] = Product::select('id', 'name', 'price', 'level', 'picture')->get();
        return view('reservation.create', $data);
    }

    /**
     * Get customer warranties (AJAX)
     */
    public function getCustomerWarranties(Request $request)
    {
        $customerId = $request->customer_id;
        
        if (!$customerId) {
            return response()->json([]);
        }

        // Ambil semua service yang selesai untuk customer ini yang masih dalam masa garansi
        $warranties = Service::select([
                'services.id as service_id',
                'services.service_date',
                'services.note as warranty_info',
                'vehicles.id as vehicle_id',
                'vehicles.name as vehicle_name',
                'reservations.customer_id'
            ])
            ->join('reservations', 'services.reservation_id', '=', 'reservations.id')
            ->join('vehicles', 'reservations.vehicle_id', '=', 'vehicles.id')
            ->where('reservations.customer_id', $customerId)
            ->where('services.status', 'Finish')
            ->whereNotNull('services.note') // Ada garansi
            ->whereNotNull('services.service_date')
            ->get()
            ->filter(function ($service) {
                // Filter hanya yang masih dalam masa garansi
                return $this->isWarrantyValid($service->service_date, $service->warranty_info);
            })
            ->map(function ($service) {
                $warrantyEndDate = $this->calculateWarrantyEndDate($service->service_date, $service->warranty_info);
                return [
                    'service_id' => $service->service_id,
                    'service_date' => Carbon::parse($service->service_date)->format('d-m-Y'),
                    'warranty_info' => $service->warranty_info,
                    'warranty_end_date' => $warrantyEndDate ? $warrantyEndDate->format('d-m-Y') : null,
                    'vehicle_id' => $service->vehicle_id,
                    'vehicle_name' => $service->vehicle_name,
                ];
            });

        return response()->json($warranties->values());
    }

    /**
     * Check if warranty is still valid
     */
    private function isWarrantyValid($serviceDate, $warrantyInfo)
    {
        if (!$serviceDate || !$warrantyInfo) {
            return false;
        }

        $endDate = $this->calculateWarrantyEndDate($serviceDate, $warrantyInfo);
        
        return $endDate && $endDate->gte(Carbon::today());
    }

    /**
     * Calculate warranty end date based on warranty info
     */
    private function calculateWarrantyEndDate($serviceDate, $warrantyInfo)
    {
        $serviceDate = Carbon::parse($serviceDate);
        $warrantyInfo = strtolower(trim($warrantyInfo));

        // Parse various warranty formats
        if (preg_match('/(\d+)\s*hari/', $warrantyInfo, $matches)) {
            $days = (int) $matches[1];
            return $serviceDate->addDays($days);
        }

        if (preg_match('/(\d+)\s*minggu/', $warrantyInfo, $matches)) {
            $weeks = (int) $matches[1];
            return $serviceDate->addWeeks($weeks);
        }

        if (preg_match('/(\d+)\s*bulan/', $warrantyInfo, $matches)) {
            $months = (int) $matches[1];
            return $serviceDate->addMonths($months);
        }

        if (preg_match('/(\d+)\s*tahun/', $warrantyInfo, $matches)) {
            $years = (int) $matches[1];
            return $serviceDate->addYears($years);
        }

        // Default patterns for common warranty terms
        if (strpos($warrantyInfo, '7 hari') !== false) {
            return $serviceDate->addDays(7);
        }
        if (strpos($warrantyInfo, '1 bulan') !== false) {
            return $serviceDate->addMonth();
        }
        if (strpos($warrantyInfo, '3 bulan') !== false) {
            return $serviceDate->addMonths(3);
        }
        if (strpos($warrantyInfo, '6 bulan') !== false) {
            return $serviceDate->addMonths(6);
        }
        if (strpos($warrantyInfo, '1 tahun') !== false) {
            return $serviceDate->addYear();
        }

        return null;
    }

    /**
     * Get vehicles by customer ID via AJAX
     */
    public function getVehiclesByCustomer(Request $request)
    {
        $customer = Customer::with('vehicles')->find($request->customer_id);
        return response()->json($customer ? $customer->vehicles : []);
    }

    /**
     * Get products by package ID via AJAX
     */
    public function getProductsByPackage(Request $request)
    {
        $package = Package::with('products')->find($request->package_id);
        return response()->json($package ? $package->products : []);
    }

    /**
     * Store a newly created resource in storage.
     */
       public function store(Request $request)
{
    $request->validate([
        'customer_id' => 'required',
        'vehicle_id' => 'required',
        'vehicle_complaint' => 'required',
        'reservation_date' => 'required|date|after_or_equal:today',
        'reservation_time' => 'required',
        'reservation_origin' => 'required',
        'service_type' => 'required|in:package,non_package,service_only,warranty_claim,unknown',
    ]);

    // Validasi tambahan berdasarkan tipe layanan
    if ($request->service_type == 'package') {
        $request->validate([
            'package_id' => 'required',
        ]);
    } elseif ($request->service_type == 'non_package') {
        $request->validate([
            'selected_products' => 'required|array|min:1',
            'service_category' => 'required|in:ringan,sedang,berat',
        ]);
    } elseif ($request->service_type == 'warranty_claim') {
        $request->validate([
            'warranty_service_id' => 'required',
        ]);
        
        $originalService = Service::find($request->warranty_service_id);
        if (!$originalService || !$this->isWarrantyValid($originalService->service_date, $originalService->note)) {
            throw ValidationException::withMessages([
                'warranty_service_id' => 'Garansi sudah tidak berlaku atau tidak valid.'
            ]);
        }
    }

    // HAPUS validasi slot otomatis - sekarang user sudah tahu sebelumnya lewat tombol
    // try {
    //     $this->validateReservationSlot($request);
    // } catch (ValidationException $e) {
    //     throw $e;
    // }

    // Lanjut proses normal
    DB::beginTransaction();
    try {
        $data = $request->except('_token', 'selected_products', 'service_type', 'warranty_service_id');
        
        if ($request->service_type === 'non_package') {
            $data['service_category'] = $request->service_category;
        }
        
        // Siapkan package_detail berdasarkan tipe layanan
        switch ($request->service_type) {
            case 'package':
                $package = Package::with('products')->find($request->package_id);
                $package_detail = [
                    'type' => 'package',
                    'package_id' => $package->id,
                    'package_name' => $package->name,
                    'products' => $package->products->map(function($product) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'price' => $product->price,
                        ];
                    })->toArray()
                ];
                break;

            case 'non_package':
                $data['package_id'] = null;
                $products = Product::whereIn('id', $request->selected_products)->get();
                $package_detail = [
                    'type' => 'non_package',
                    'package_id' => null,
                    'package_name' => 'Layanan Non-Paket',
                    'service_category' => $request->service_category,
                    'service_category_name' => ucfirst($request->service_category),
                    'products' => $products->map(function($product) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'price' => $product->price,
                        ];
                    })->toArray()
                ];
                break;

            case 'service_only':
                $data['package_id'] = null;
                $package_detail = [
                    'type' => 'service_only',
                    'package_id' => null,
                    'package_name' => 'Layanan Jasa',
                    'products' => [],
                    'service_fee' => $request->service_fee ?? 0
                ];
                break;

            case 'warranty_claim':
                $data['package_id'] = null;
                $originalService = Service::with('reservation')->find($request->warranty_service_id);
                $package_detail = [
                    'type' => 'warranty_claim',
                    'package_id' => null,
                    'package_name' => 'Klaim Garansi',
                    'products' => [],
                    'original_service_id' => $originalService->id,
                    'original_service_date' => $originalService->service_date,
                    'warranty_info' => $originalService->note,
                    'is_free' => true
                ];
                break;

            case 'unknown':
                $data['package_id'] = null;
                $package_detail = [
                    'type' => 'unknown',
                    'package_id' => null,
                    'package_name' => 'Belum Diketahui',
                    'products' => [],
                    'additional_products' => []
                ];
                break;

            default:
                throw new \Exception('Tipe layanan tidak valid');
        }

        $data['package_detail'] = $package_detail;
        $reservation = Reservation::create($data);
        
        // Buat service record
        $servis['reservation_id'] = $reservation->id;
        $servis['mechanic_id'] = null;
        Service::create($servis);

        // Load relasi untuk WhatsApp
        $reservation->load(['customer', 'vehicle']);
        
        // KIRIM KONFIRMASI WHATSAPP untuk reservasi baru
        $this->whatsappService->sendReservationConfirmation($reservation);
        
        DB::commit();

        $message = $request->service_type === 'warranty_claim' 
            ? 'Reservasi klaim garansi berhasil ditambah dan konfirmasi WhatsApp telah dikirim!'
            : 'Reservasi berhasil ditambah dan konfirmasi WhatsApp telah dikirim!';

        return redirect('reservation')->with('flash-success', $message);

    } catch (\Throwable $th) {
        DB::rollBack();
        throw $th;
    }
}

    // Method lainnya tetap sama seperti sebelumnya...
    // (addProductToNonPackage, removeProductFromNonPackage, show, dll.)

    public function show(Reservation $reservation)
    {
        $reservation = Reservation::with([
            'customer', 'package.products', 'service', 'vehicle'
        ])->findOrFail($reservation->id);

        $data['reservation']  = $reservation;
        $data['mechanics']    = Mechanic::all();
        $data['allProducts']  = Product::all();

        $packageDetail = $reservation->package_detail;
        if (is_string($packageDetail)) {
            $packageDetail = json_decode($packageDetail, true);
            if (is_string($packageDetail)) {
                $packageDetail = json_decode($packageDetail, true);
            }
        }

        $packageDetail = is_array($packageDetail) ? $packageDetail : [];
        $data['packageType'] = $packageDetail['type'] ?? 'unknown';

        // Tambahan: pastikan produk utama dan produk tambahan dipisah
        $data['products'] = $packageDetail['products'] ?? [];
        $data['additionalProducts'] = $packageDetail['additional_products'] ?? [];
        
        // Tambahkan informasi jenis service untuk non_package
        $data['serviceCategory'] = $packageDetail['service_category'] ?? null;
        $data['serviceCategoryName'] = $packageDetail['service_category_name'] ?? null;

        // Hitung total harga - GRATIS untuk warranty claim
        if ($data['packageType'] === 'warranty_claim') {
            $data['totalPrice'] = 0;
            $data['isWarrantyClaim'] = true;
        } else {
            $data['totalPrice'] = collect($data['products'])->sum('price') + collect($data['additionalProducts'])->sum('price');
            $data['isWarrantyClaim'] = false;
        }

        return view('reservation.show', $data);
    }

    // Sisa method lainnya tetap sama...
    // Copy semua method lainnya dari kode asli Anda

// Tambahkan method ini di ReservationController.php

/**
 * Method untuk menambah produk ke reservasi tipe 'non_package'
 */
public function addProductToNonPackage(Request $request, Reservation $reservation)
{
    // Validasi bahwa reservasi adalah tipe 'non_package' atau 'unknown'
    $packageDetail = $reservation->package_detail;
    if (is_string($packageDetail)) {
        $packageDetail = json_decode($packageDetail, true);
    }
    
    if (!in_array($packageDetail['type'], ['non_package', 'unknown'])) {
        return response()->json([
            'success' => false,
            'message' => 'Hanya reservasi dengan tipe "Non-Paket" atau "Belum Diketahui" yang bisa menambah produk'
        ], 422);
    }

    $request->validate([
        'product_ids' => 'required|array',
        'product_ids.*' => 'exists:products,id'
    ]);

    DB::beginTransaction();
    try {
        $products = Product::whereIn('id', $request->product_ids)->get();
        
        // Untuk tipe non_package, tambahkan ke products utama
        if ($packageDetail['type'] == 'non_package') {
            foreach ($products as $product) {
                $packageDetail['products'][] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                ];
            }
        } 
        // Untuk tipe unknown, tambahkan ke additional_products
        else {
            foreach ($products as $product) {
                $packageDetail['additional_products'][] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'added_at' => now()->toDateTimeString()
                ];
            }
        }

        // Update package_detail
        $reservation->package_detail = $packageDetail;
        $reservation->save();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan'
        ]);

    } catch (\Throwable $th) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Gagal menambahkan produk: ' . $th->getMessage()
        ], 500);
    }
}

/**
 * Method untuk menghapus produk dari reservasi tipe 'non_package'
 */
public function removeProductFromNonPackage(Request $request, Reservation $reservation)
{
    $packageDetail = $reservation->package_detail;
    if (is_string($packageDetail)) {
        $packageDetail = json_decode($packageDetail, true);
    }
    
    if (!in_array($packageDetail['type'], ['non_package', 'unknown'])) {
        return response()->json([
            'success' => false,
            'message' => 'Hanya reservasi dengan tipe "Non-Paket" atau "Belum Diketahui" yang bisa menghapus produk'
        ], 422);
    }

    $request->validate([
        'product_index' => 'required|integer'
    ]);

    DB::beginTransaction();
    try {
        $productIndex = $request->product_index;

        // Untuk tipe non_package, hapus dari products utama
        if ($packageDetail['type'] == 'non_package') {
            if (isset($packageDetail['products'][$productIndex])) {
                unset($packageDetail['products'][$productIndex]);
                $packageDetail['products'] = array_values($packageDetail['products']);
            }
        } 
        // Untuk tipe unknown, hapus dari additional_products
        else {
            if (isset($packageDetail['additional_products'][$productIndex])) {
                unset($packageDetail['additional_products'][$productIndex]);
                $packageDetail['additional_products'] = array_values($packageDetail['additional_products']);
            }
        }

        // Update package_detail
        $reservation->package_detail = $packageDetail;
        $reservation->save();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus'
        ]);

    } catch (\Throwable $th) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Gagal menghapus produk: ' . $th->getMessage()
        ], 500);
    }
}
    public function sendProductConfirmation(Request $request, Reservation $reservation)
    {
        try {
            // Ambil detail paket dan decode bila perlu
            $packageDetail = $reservation->package_detail;
            if (is_string($packageDetail)) {
                $packageDetail = json_decode($packageDetail, true);
                if (is_string($packageDetail)) {
                    $packageDetail = json_decode($packageDetail, true);
                }
            }

            // Validasi tipe 'unknown'
            if (!is_array($packageDetail) || ($packageDetail['type'] ?? '') !== 'unknown') {
                $msg = 'Hanya reservasi dengan tipe "Belum Diketahui" yang bisa mengirim konfirmasi produk';
                Log::warning('Invalid package type', [
                    'reservation_id' => $reservation->id,
                    'package_type'   => $packageDetail['type'] ?? null
                ]);
                return $this->handleResponse($request, false, $msg, 422);
            }

            // Ambil produk
            $products            = $packageDetail['products']            ?? [];
            $additionalProducts  = $packageDetail['additional_products'] ?? [];
            if (empty($products) && empty($additionalProducts)) {
                $msg = 'Belum ada produk yang ditambahkan untuk dikonfirmasi';
                Log::warning('No products found', ['reservation_id' => $reservation->id]);
                return $this->handleResponse($request, false, $msg, 422);
            }

            // Load relations
            $reservation->load(['customer', 'vehicle']);
            if (! $reservation->customer?->phone) {
                $msg = 'Nomor telepon customer tidak ditemukan';
                Log::error('Customer phone not found', ['reservation_id' => $reservation->id]);
                return $this->handleResponse($request, false, $msg, 422);
            }

            // Kirim via service
            $result = app(WhatsAppService::class)
                ->sendProductConfirmation($reservation, $products, $additionalProducts);

            if ($result['success']) {
                // tandai sudah terkirim
                $packageDetail['confirmation_sent']      = true;
                $packageDetail['confirmation_sent_at']   = now()->toDateTimeString();
                $reservation->package_detail             = json_encode($packageDetail);
                $reservation->save();

                Log::info('Product confirmation sent', ['reservation_id' => $reservation->id]);
                $msg = 'Konfirmasi produk berhasil dikirim ke customer';
                return $this->handleResponse($request, true, $msg);
            } else {
                $err  = $result['error'] ?? 'Unknown error';
                Log::error('WhatsApp service failed', [
                    'reservation_id' => $reservation->id,
                    'error'          => $err
                ]);
                return $this->handleResponse($request, false, 'Gagal mengirim konfirmasi: '.$err, 500);
            }

        } catch (\Throwable $th) {
            Log::error('Exception in sendProductConfirmation', [
                'reservation_id' => $reservation->id,
                'error'          => $th->getMessage()
            ]);
            return $this->handleResponse(
                $request,
                false,
                'Terjadi kesalahan sistem: '.$th->getMessage(),
                500
            );
        }
    }

    /**
     * Helper untuk uniform response JSON vs Redirect+Flash
     */
    protected function handleResponse(Request $request, bool $success, string $message, int $status = 200)
    {
        if ($request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message
            ], $status);
        }

        if ($success) {
            return redirect()->back()->with('success', $message);
        } else {
            return redirect()->back()
                             ->withInput()
                             ->withErrors($message);
        }
    }


    /**
     * Method untuk menghapus produk dari reservasi tipe 'unknown'
     */
    public function removeProductFromUnknown(Request $request, Reservation $reservation)
    {
        // Validasi bahwa reservasi adalah tipe 'unknown'
        if ($reservation->package_detail['type'] !== 'unknown') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya reservasi dengan tipe "Belum Diketahui" yang bisa menghapus produk'
            ], 422);
        }

        $request->validate([
            'product_index' => 'required|integer'
        ]);

        DB::beginTransaction();
        try {
            $packageDetail = $reservation->package_detail;
            $productIndex = $request->product_index;

            // Hapus produk berdasarkan index
            if (isset($packageDetail['additional_products'][$productIndex])) {
                unset($packageDetail['additional_products'][$productIndex]);
                // Re-index array
                $packageDetail['additional_products'] = array_values($packageDetail['additional_products']);
            }

            // Update package_detail
            $reservation->package_detail = $packageDetail;
            $reservation->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil dihapus'
            ]);

        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus produk: ' . $th->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Reservation  $reservation
     * @return \Illuminate\Http\Response
     */
    public function edit(Reservation $reservation)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Reservation  $reservation
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Reservation $reservation)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Reservation  $reservation
     * @return \Illuminate\Http\Response
     */
    public function destroy(Reservation $reservation)
    {
        //
    }

    /**
     * Method untuk membersihkan data yang sudah rusak (double encoded)
     */
    public function fixCorruptedData()
    {
        try {
            // Cari semua reservasi dengan package_detail yang ter-encode ganda
            $reservations = Reservation::whereRaw('package_detail LIKE \'"%{%\'')->get();
            
            $fixedCount = 0;
            foreach ($reservations as $reservation) {
                // Decode string JSON yang rusak
                $decodedOnce = json_decode($reservation->package_detail, true);
                
                if (is_string($decodedOnce)) {
                    // Jika masih string, decode sekali lagi
                    $cleanData = json_decode($decodedOnce, true);
                    
                    if (is_array($cleanData)) {
                        // Update dengan data yang sudah bersih
                        $reservation->package_detail = $cleanData;
                        $reservation->save();
                        $fixedCount++;
                    }
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => "Berhasil memperbaiki {$fixedCount} data reservasi"
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbaiki data: ' . $e->getMessage()
            ]);
        }
    }

    public function printForm()
    {
        return view('reservation.print-form');
    }

    /**
     * Print laporan berdasarkan bulan yang dipilih
     */
    public function printMonthlyReport(Request $request)
    {
        $request->validate([
            'month' => 'required',
            'year' => 'required|numeric|min:2020|max:' . (date('Y') + 1)
        ]);

        $month = $request->month;
        $year = $request->year;
        
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $monthNames[(int)$month];
        
        // Ambil hanya reservasi dengan status Selesai dan Finish
        $reservations = Reservation::with([
            'customer', 
            'package.products', 
            'vehicle', 
            'service.mechanic', 
            'service.payment'
        ])
        ->whereMonth('reservation_date', $month)
        ->whereYear('reservation_date', $year)
        ->whereHas('service', function($q) {
            $q->whereIn('status', ['Selesai', 'Finish']);
        })
        ->orderBy('reservation_date', 'asc')
        ->orderBy('reservation_time', 'asc')
        ->get();

        // Hitung statistik
        $totalReservations = $reservations->count();
        $completedServices = $reservations->count(); // Sudah terfilter hanya selesai/finish
        $totalRevenue = $reservations->where('service.payment')->sum(function($reservation) {
            return $reservation->service->payment ? $reservation->service->payment->total_amount : 0;
        });

        return view('reservation.print-monthly', compact(
            'reservations', 
            'month', 
            'year', 
            'monthName',
            'totalReservations',
            'completedServices',
            'totalRevenue'
        ));
    }

    /**
     * Print laporan harian (method yang sudah ada, diperbaiki)
     */
    public function printDailyReport(Request $request)
    {
        $date = $request->date ? $request->date : date('Y-m-d');

        // Ambil hanya reservasi dengan status Selesai dan Finish
        $reservations = Reservation::with([
            'customer', 
            'package.products', 
            'vehicle', 
            'service.mechanic', 
            'service.payment'
        ])
        ->whereDate('reservation_date', $date)
        ->whereHas('service', function($q) {
            $q->whereIn('status', ['Selesai', 'Finish']);
        })
        ->orderBy('reservation_time', 'asc')
        ->get();

        return view('reservation.print-daily', compact('reservations', 'date'));
    }
/**
 * Validasi ketersediaan slot reservasi dengan kategori service
 * Dan kirim WhatsApp jika slot penuh
 */

private function validateReservationSlot(Request $request)
{
    $reservationDate = $request->reservation_date;
    $serviceType = $request->service_type;
    $serviceCategory = $request->service_category;
    $customerId = $request->customer_id;

    Log::info('=== VALIDASI SLOT RESERVASI ===', [
        'reservation_date' => $reservationDate,
        'service_type' => $serviceType,
        'service_category' => $serviceCategory,
        'customer_id' => $customerId
    ]);

    // Hanya validasi untuk tipe non_package dengan service_category
    if ($serviceType !== 'non_package' || !$serviceCategory) {
        Log::info('Skip validasi slot - bukan non_package atau tidak ada service_category');
        return;
    }

    $carbonDate = Carbon::parse($reservationDate);
    $startOfWeek = $carbonDate->copy()->startOfWeek();
    $endOfWeek = $carbonDate->copy()->endOfWeek();

    $slotFullMessage = '';
    $isSlotFull = false;
    $period = '';
    $reservations = collect(); // Initialize dengan collection kosong
    
    switch (strtolower($serviceCategory)) {
        case 'berat':
            $period = 'minggu';
            $reservations = Reservation::whereBetween('reservation_date', [$startOfWeek, $endOfWeek])
                ->get()
                ->filter(function ($reservation) {
                    $detail = $reservation->package_detail;
                    if (is_string($detail)) {
                        $detail = json_decode($detail, true);
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                        }
                    }
                    return isset($detail['service_category']) && $detail['service_category'] === 'berat';
                });
            
            Log::info('Reservasi berat minggu ini', [
                'count' => $reservations->count(),
                'limit' => 3
            ]);
            
            if ($reservations->count() >= 3) {
                $isSlotFull = true;
                $slotFullMessage = 'Kuota servis berat minggu ini sudah penuh (maksimal 3 reservasi per minggu).';
            }
            break;

        case 'sedang':
            $period = 'minggu';
            $reservations = Reservation::whereBetween('reservation_date', [$startOfWeek, $endOfWeek])
                ->get()
                ->filter(function ($reservation) {
                    $detail = $reservation->package_detail;
                    if (is_string($detail)) {
                        $detail = json_decode($detail, true);
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                        }
                    }
                    return isset($detail['service_category']) && $detail['service_category'] === 'sedang';
                });
            
            Log::info('Reservasi sedang minggu ini', [
                'count' => $reservations->count(),
                'limit' => 14
            ]);
            
            if ($reservations->count() >= 14) {
                $isSlotFull = true;
                $slotFullMessage = 'Kuota servis sedang minggu ini sudah penuh (maksimal 14 reservasi per minggu).';
            }
            break;

        case 'ringan':
            $period = 'hari';
            $reservations = Reservation::whereDate('reservation_date', $reservationDate)
                ->get()
                ->filter(function ($reservation) {
                    $detail = $reservation->package_detail;
                    if (is_string($detail)) {
                        $detail = json_decode($detail, true);
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                        }
                    }
                    return isset($detail['service_category']) && $detail['service_category'] === 'ringan';
                });
            
            Log::info('Reservasi ringan hari ini', [
                'count' => $reservations->count(),
                'limit' => 5
            ]);
            
            if ($reservations->count() >= 5) {
                $isSlotFull = true;
                $slotFullMessage = 'Kuota servis ringan hari ini sudah penuh (maksimal 5 reservasi per hari).';
            }
            break;
    }

    // PERBAIKAN UTAMA: Jika slot penuh, KIRIM WHATSAPP DULU, BARU throw exception
    if ($isSlotFull) {
        Log::warning('🚫 SLOT PENUH DETECTED - AKAN KIRIM WHATSAPP', [
            'service_category' => $serviceCategory,
            'period' => $period,
            'message' => $slotFullMessage
        ]);
        
        // KIRIM WHATSAPP DULU sebelum throw exception
        try {
            Log::info('🚀 MEMULAI PENGIRIMAN WHATSAPP SLOT PENUH...');
            
            // PERBAIKAN: Load customer dengan error handling yang lebih baik
            $customer = Customer::find($customerId);
            if (!$customer) {
                Log::error('❌ Customer tidak ditemukan', ['customer_id' => $customerId]);
                // Tetap throw exception validasi meskipun customer tidak ditemukan
                throw ValidationException::withMessages([
                    'reservation_date' => $slotFullMessage . ' (Customer tidak ditemukan untuk notifikasi)'
                ]);
            }

            if (!$customer->phone) {
                Log::warning('⚠️ Customer tidak memiliki nomor telepon', [
                    'customer_id' => $customerId,
                    'customer_name' => $customer->name
                ]);
                // Tetap lanjut throw exception meskipun tidak ada phone
                throw ValidationException::withMessages([
                    'reservation_date' => $slotFullMessage . ' (Nomor telepon customer tidak tersedia untuk notifikasi)'
                ]);
            }

            // Generate alternatif tanggal
            $alternativeDates = $this->getAlternativeDates($serviceCategory, $period, $carbonDate);
            
            Log::info('📅 Alternative dates generated', [
                'count' => count($alternativeDates)
            ]);

            // PERBAIKAN: Gunakan try-catch khusus untuk WhatsApp service
            $waResult = $this->whatsappService->sendSlotFullNotification(
                $customer, 
                $serviceCategory, 
                $period, 
                $carbonDate, 
                $alternativeDates
            );

            if ($waResult['success']) {
                Log::info('✅ WHATSAPP SLOT PENUH BERHASIL DIKIRIM', [
                    'customer_id' => $customerId,
                    'customer_phone' => $customer->phone,
                    'service_category' => $serviceCategory
                ]);
            } else {
                Log::error('❌ WHATSAPP SLOT PENUH GAGAL DIKIRIM', [
                    'customer_id' => $customerId,
                    'error' => $waResult['error'] ?? 'Unknown error'
                ]);
                // Jangan throw exception di sini, biarkan proses validasi tetap jalan
            }
            
        } catch (ValidationException $ve) {
            // Re-throw validation exception
            throw $ve;
        } catch (\Exception $waException) {
            Log::error('❌ EXCEPTION SAAT KIRIM WHATSAPP SLOT PENUH', [
                'customer_id' => $customerId,
                'error' => $waException->getMessage(),
                'trace' => $waException->getTraceAsString()
            ]);
            // Jangan throw exception WhatsApp, biarkan validasi tetap jalan
        }
        
        // SEKARANG throw exception validasi untuk user (dengan info WhatsApp jika berhasil)
        Log::info('🚫 THROWING VALIDATION EXCEPTION');
        throw ValidationException::withMessages([
            'reservation_date' => $slotFullMessage
        ]);
        
    } else {
        Log::info('✅ Slot masih tersedia', [
            'service_category' => $serviceCategory,
            'current_count' => $reservations->count()
        ]);
    }
}
/**
 * Check slot availability via AJAX
 */
public function checkSlotAvailability(Request $request)
{
    try {
        $reservationDate = $request->reservation_date;
        $serviceType = $request->service_type;
        $serviceCategory = $request->service_category;
        $customerId = $request->customer_id;

        Log::info('=== CHECK SLOT AVAILABILITY ===', [
            'reservation_date' => $reservationDate,
            'service_type' => $serviceType,
            'service_category' => $serviceCategory,
            'customer_id' => $customerId
        ]);

        // Hanya validasi untuk tipe non_package dengan service_category
        if ($serviceType !== 'non_package' || !$serviceCategory) {
            return response()->json([
                'available' => true,
                'message' => 'Slot tersedia (tidak perlu validasi untuk tipe layanan ini)'
            ]);
        }

        $carbonDate = Carbon::parse($reservationDate);
        $startOfWeek = $carbonDate->copy()->startOfWeek();
        $endOfWeek = $carbonDate->copy()->endOfWeek();

        $isSlotFull = false;
        $slotFullMessage = '';
        
        switch (strtolower($serviceCategory)) {
            case 'berat':
                $reservations = Reservation::whereBetween('reservation_date', [$startOfWeek, $endOfWeek])
                    ->get()
                    ->filter(function ($reservation) {
                        $detail = $reservation->package_detail;
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                            if (is_string($detail)) {
                                $detail = json_decode($detail, true);
                            }
                        }
                        return isset($detail['service_category']) && $detail['service_category'] === 'berat';
                    });
                
                if ($reservations->count() >= 3) {
                    $isSlotFull = true;
                    $slotFullMessage = 'Kuota servis berat minggu ini sudah penuh (maksimal 3 reservasi per minggu).';
                }
                break;

            case 'sedang':
                $reservations = Reservation::whereBetween('reservation_date', [$startOfWeek, $endOfWeek])
                    ->get()
                    ->filter(function ($reservation) {
                        $detail = $reservation->package_detail;
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                            if (is_string($detail)) {
                                $detail = json_decode($detail, true);
                            }
                        }
                        return isset($detail['service_category']) && $detail['service_category'] === 'sedang';
                    });
                
                if ($reservations->count() >= 14) {
                    $isSlotFull = true;
                    $slotFullMessage = 'Kuota servis sedang minggu ini sudah penuh (maksimal 14 reservasi per minggu).';
                }
                break;

            case 'ringan':
                $reservations = Reservation::whereDate('reservation_date', $reservationDate)
                    ->get()
                    ->filter(function ($reservation) {
                        $detail = $reservation->package_detail;
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                            if (is_string($detail)) {
                                $detail = json_decode($detail, true);
                            }
                        }
                        return isset($detail['service_category']) && $detail['service_category'] === 'ringan';
                    });
                
                if ($reservations->count() >= 5) {
                    $isSlotFull = true;
                    $slotFullMessage = 'Kuota servis ringan hari ini sudah penuh (maksimal 5 reservasi per hari).';
                }
                break;
        }

        if ($isSlotFull) {
            return response()->json([
                'available' => false,
                'message' => $slotFullMessage,
                'errors' => [
                    'reservation_date' => [$slotFullMessage]
                ]
            ]);
        } else {
            return response()->json([
                'available' => true,
                'message' => 'Slot tersedia untuk tanggal dan kategori service yang dipilih.'
            ]);
        }

    } catch (\Exception $e) {
        Log::error('Error checking slot availability', [
            'error' => $e->getMessage(),
            'request_data' => $request->all()
        ]);
        
        return response()->json([
            'available' => true,
            'message' => 'Tidak dapat memeriksa ketersediaan slot. Silakan coba lagi.'
        ], 500);
    }
}

/**
 * Kirim WhatsApp alternatif saat slot penuh
 */
public function sendSlotFullWhatsApp(Request $request)
{
    try {
        $reservationDate = $request->date;
        $serviceCategory = $request->serviceCategory;
        $customerId = $request->customerId;

        Log::info('=== SEND SLOT FULL WHATSAPP ===', [
            'reservation_date' => $reservationDate,
            'service_category' => $serviceCategory,
            'customer_id' => $customerId
        ]);

        // Validasi input
        if (!$reservationDate || !$serviceCategory || !$customerId) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak lengkap. Silakan periksa tanggal, kategori service, dan customer.'
            ], 400);
        }

        // Ambil data customer
        $customer = Customer::find($customerId);
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer tidak ditemukan.'
            ], 404);
        }

        if (!$customer->phone) {
            return response()->json([
                'success' => false,
                'message' => 'Customer tidak memiliki nomor telepon.'
            ], 400);
        }

        $carbonDate = Carbon::parse($reservationDate);
        $period = in_array(strtolower($serviceCategory), ['berat', 'sedang']) ? 'minggu' : 'hari';

        // Generate alternatif tanggal
        $alternativeDates = $this->getAlternativeDates($serviceCategory, $period, $carbonDate);

        // Kirim WhatsApp
        $result = $this->whatsappService->sendSlotFullNotification(
            $customer, 
            $serviceCategory, 
            $period, 
            $carbonDate, 
            $alternativeDates
        );

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'WhatsApp berhasil dikirim ke ' . $customer->name . ' dengan alternatif tanggal.'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim WhatsApp: ' . ($result['error'] ?? 'Unknown error')
            ], 500);
        }

    } catch (\Exception $e) {
        Log::error('Error sending slot full WhatsApp', [
            'error' => $e->getMessage(),
            'request_data' => $request->all()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * PERBAIKAN: Method untuk generate alternatif tanggal (dipindahkan dari validateReservationSlot)
 */
private function getAlternativeDates($serviceCategory, $period, $requestedDate)
{
    $alternatives = [];
    
    try {
        $startDate = $requestedDate->copy();
        $maxDaysToCheck = 30;
        $foundAlternatives = 0;
        $maxAlternatives = 5;
        
        Log::info('🔍 Mencari alternatif tanggal...', [
            'service_category' => $serviceCategory,
            'requested_date' => $requestedDate->format('Y-m-d'),
            'max_days_to_check' => $maxDaysToCheck
        ]);
        
        for ($i = 1; $i <= $maxDaysToCheck && $foundAlternatives < $maxAlternatives; $i++) {
            $checkDate = $startDate->copy()->addDays($i);
            
            // Skip weekends untuk hari kerja
            if ($checkDate->isWeekend()) {
                Log::debug("Skipping weekend: " . $checkDate->format('Y-m-d'));
                continue;
            }
            
            try {
                if ($this->isDateAvailable($serviceCategory, $checkDate)) {
                    $alternatives[] = [
                        'date' => $checkDate->format('Y-m-d'),
                        'formatted_date' => $checkDate->format('d-m-Y'),
                        'day_name' => $this->getIndonesianDayName($checkDate->dayOfWeek)
                    ];
                    $foundAlternatives++;
                    
                    Log::debug("✅ Found alternative: " . $checkDate->format('d-m-Y'));
                }
            } catch (\Exception $e) {
                Log::warning('Error checking date availability', [
                    'date' => $checkDate->format('Y-m-d'),
                    'error' => $e->getMessage()
                ]);
                continue;
            }
        }
        
        Log::info('📅 Alternatif tanggal selesai digenerate', [
            'found_alternatives' => $foundAlternatives,
            'alternatives' => $alternatives
        ]);
        
    } catch (\Exception $e) {
        Log::error('❌ Error generating alternative dates', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return [];
    }
    
    return $alternatives;
}

/**
 * PERBAIKAN: Method pengecekan availability
 */
private function isDateAvailable($serviceCategory, $checkDate)
{
    try {
        switch (strtolower($serviceCategory)) {
            case 'berat':
                $startOfWeek = $checkDate->copy()->startOfWeek();
                $endOfWeek = $checkDate->copy()->endOfWeek();
                
                $reservations = Reservation::whereBetween('reservation_date', [$startOfWeek, $endOfWeek])
                    ->get()
                    ->filter(function ($reservation) {
                        $detail = $reservation->package_detail;
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                            if (is_string($detail)) {
                                $detail = json_decode($detail, true);
                            }
                        }
                        return is_array($detail) && isset($detail['service_category']) && $detail['service_category'] === 'berat';
                    });
                
                return $reservations->count() < 3;
                
            case 'sedang':
                $startOfWeek = $checkDate->copy()->startOfWeek();
                $endOfWeek = $checkDate->copy()->endOfWeek();
                
                $reservations = Reservation::whereBetween('reservation_date', [$startOfWeek, $endOfWeek])
                    ->get()
                    ->filter(function ($reservation) {
                        $detail = $reservation->package_detail;
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                            if (is_string($detail)) {
                                $detail = json_decode($detail, true);
                            }
                        }
                        return is_array($detail) && isset($detail['service_category']) && $detail['service_category'] === 'sedang';
                    });
                
                return $reservations->count() < 14;
                
            case 'ringan':
                $reservations = Reservation::whereDate('reservation_date', $checkDate->format('Y-m-d'))
                    ->get()
                    ->filter(function ($reservation) {
                        $detail = $reservation->package_detail;
                        if (is_string($detail)) {
                            $detail = json_decode($detail, true);
                            if (is_string($detail)) {
                                $detail = json_decode($detail, true);
                            }
                        }
                        return is_array($detail) && isset($detail['service_category']) && $detail['service_category'] === 'ringan';
                    });
                
                return $reservations->count() < 5;
                
            default:
                Log::warning('Unknown service category', ['category' => $serviceCategory]);
                return true;
        }
        
    } catch (\Exception $e) {
        Log::error('❌ Error checking date availability', [
            'date' => $checkDate->format('Y-m-d'),
            'service_category' => $serviceCategory,
            'error' => $e->getMessage()
        ]);
        return false;
    }
}

/**
 * Method Indonesian day name
 */
private function getIndonesianDayName($dayOfWeek)
{
    $dayNames = [
        0 => 'Minggu',
        1 => 'Senin', 
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu'
    ];
    
    return $dayNames[$dayOfWeek] ?? 'Tidak Diketahui';
}
}