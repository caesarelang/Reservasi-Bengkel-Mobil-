<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MechanicController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PackageProductController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;
// Tambahkan route ini ke web.php


// BARU: Routes untuk slot checking dan WhatsApp
Route::post('reservation/check-slot-availability', [ReservationController::class, 'checkSlotAvailability'])->name('reservation.check-slot');
Route::post('reservation/send-slot-full-whatsapp', [ReservationController::class, 'sendSlotFullWhatsApp'])->name('reservation.send-slot-whatsapp');

// Route untuk warranty claim
Route::get('reservation/get-customer-warranties', [ReservationController::class, 'getCustomerWarranties'])
    ->name('reservation.get-customer-warranties');

// Route yang sudah ada sebelumnya (pastikan sudah ada)
Route::post('reservation/check-availability', [ReservationController::class, 'checkAvailability'])
    ->name('reservation.check-availability');

Route::get('reservation/get-vehicles-by-customer', [ReservationController::class, 'getVehiclesByCustomer'])
    ->name('reservation.get-vehicles-by-customer');

Route::get('reservation/get-products-by-package', [ReservationController::class, 'getProductsByPackage'])
    ->name('reservation.get-products-by-package');
Route::post('reservation/{reservation}/send-product-confirmation', [ReservationController::class, 'sendProductConfirmation'])
    ->name('reservation.send-product-confirmation');
// Add this route for checking availability - ADD THIS LINE
Route::post('/reservation/check-availability', [ReservationController::class, 'checkAvailability'])->name('reservation.check-availability');

// Your existing routes
Route::get('/login', [AuthController::class, 'getLogin'])->name('login');
Route::post('/login', [AuthController::class, 'postLogin']);
Route::post('/logout', [AuthController::class, 'postLogout'])->name('logout');
Route::get('/login3', function(){
    return view('auth.login3');
})->name('login3');

Route::middleware('auth:admin')->group(function () {
    // Route untuk menampilkan pilihan cetak (opsional, jika ingin halaman terpisah)
    Route::get('/payment/print-options', [PaymentController::class, 'printOptions'])->name('payment.print-options');
    
    // Route untuk cetak (sudah ada, tapi pastikan mendukung parameter type)
    Route::get('/payment/print', [PaymentController::class, 'print'])->name('payment.print');
    
    // Tulis routemu di sini.
    Route::get('home', [HomeController::class, 'index']);
    
    // Route untuk form pilih periode cetak
    Route::get('reservation/print-form', [ReservationController::class, 'printForm'])->name('reservation.print.form');
    
    // Route untuk cetak laporan bulanan
    Route::get('reservation/print-monthly', [ReservationController::class, 'printMonthlyReport'])->name('reservation.print.monthly');
    
    // Route untuk cetak laporan harian (sudah ada, tapi pastikan ada)
    Route::get('reservation/print-daily', [ReservationController::class, 'printDailyReport'])->name('reservation.print.daily');
    
    Route::get('/payment/print', [PaymentController::class, 'print']);

// Tambahkan route ini di routes/web.php


// Route untuk menambah produk ke reservasi (untuk tipe unknown dan non_package)
Route::post('reservation/{reservation}/add-product', [ReservationController::class, 'addProductToNonPackage']);

// Route untuk menghapus produk dari reservasi (untuk tipe unknown dan non_package)
Route::post('reservation/{reservation}/remove-product', [ReservationController::class, 'removeProductFromNonPackage']);
    // AJAX Routes for Reservation
    Route::get('/ajax/vehicles-by-customer', [ReservationController::class, 'getVehiclesByCustomer']);
    Route::get('/ajax/products-by-package', [ReservationController::class, 'getProductsByPackage']);
    
    // ADD THIS LINE - Route for checking reservation availability
    Route::post('/reservation/check-availability', [ReservationController::class, 'checkAvailability'])->name('reservation.check-availability');
    
    Route::resources([
        'category' => CategoryController::class,
        'product' => ProductController::class,
        'mechanic' => MechanicController::class,
        'customer' => CustomerController::class,
        'admin' => AdminController::class,
        'package' => PackageController::class,
        'packageproduct' => PackageProductController::class,
        'vehicle' => VehicleController::class,
        'reservation' => ReservationController::class,
        'service' => ServiceController::class,
        'payment' => PaymentController::class,
        'notification' => NotificationController::class,
    ]);
});

Route::put('/service/{service}/status', [ServiceController::class, 'update_status']);
Route::get('/notification/open/{id}', [NotificationController::class, 'open']);