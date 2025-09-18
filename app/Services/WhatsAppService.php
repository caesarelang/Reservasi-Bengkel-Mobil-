<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    private $token;
    private $baseUrl = 'https://api.fonnte.com';

    public function __construct()
    {
        $this->token = config('services.fonnte.token');
    }

    /**
     * Kirim pesan WhatsApp
     */
// Perbaikan method sendSlotFullNotification di WhatsAppService

/**
 * Kirim notifikasi WhatsApp ketika slot reservasi penuh
 * PERBAIKAN: Tambahan error handling dan logging yang lebih komprehensif
 */
public function sendSlotFullNotification($customer, $serviceCategory, $period, $requestedDate, $alternativeDates = [])
    {
        try {
            Log::info('=== WHATSAPP SLOT FULL NOTIFICATION START ===', [
                'customer_id' => $customer ? $customer->id : null,
                'customer_name' => $customer ? $customer->name : null,
                'customer_phone' => $customer ? $customer->phone : null,
                'service_category' => $serviceCategory,
                'period' => $period,
                'requested_date' => $requestedDate ? $requestedDate->format('Y-m-d') : null,
                'alternative_dates_count' => count($alternativeDates)
            ]);

            // Validasi input
            if (!$customer || !$customer->phone || !$requestedDate) {
                return [
                    'success' => false,
                    'error' => 'Invalid input data'
                ];
            }

            // Format kategori service untuk display
            $serviceCategoryName = [
                'ringan' => 'Ringan',
                'sedang' => 'Sedang', 
                'berat' => 'Berat'
            ][strtolower($serviceCategory)] ?? ucfirst($serviceCategory);

            // Format tanggal yang diminta
            $formattedRequestedDate = $requestedDate->format('d-m-Y');
            $dayName = $this->getIndonesianDayName($requestedDate->dayOfWeek);

            // PERBAIKAN: Pesan yang lebih sederhana untuk free package
            $message = "SLOT RESERVASI PENUH\n\n";
            $message .= "Halo {$customer->name},\n\n";
            $message .= "Mohon maaf, slot untuk:\n";
            $message .= "Tanggal: {$dayName}, {$formattedRequestedDate}\n";
            $message .= "Kategori: {$serviceCategoryName}\n";
            $message .= "Sudah penuh.\n\n";

            // Tambahkan alternatif tanggal (maksimal 3 untuk menghemat karakter)
            if (!empty($alternativeDates) && is_array($alternativeDates)) {
                $message .= "ALTERNATIF TANGGAL:\n";
                
                $maxAlternatives = min(3, count($alternativeDates)); // Batasi hanya 3
                for ($i = 0; $i < $maxAlternatives; $i++) {
                    $alt = $alternativeDates[$i];
                    if (is_array($alt) && isset($alt['day_name']) && isset($alt['formatted_date'])) {
                        $message .= ($i + 1) . ". {$alt['day_name']}, {$alt['formatted_date']}\n";
                    }
                }
                $message .= "\n";
            }

            $message .= "Silakan pilih tanggal alternatif atau hubungi kami.\n\n";
            $message .= "Terima kasih!";

            Log::info('📱 Simplified message composed', [
                'message_length' => strlen($message),
                'customer_id' => $customer->id
            ]);

            // Kirim pesan
            return $this->sendMessage($customer->phone, $message);

        } catch (\Exception $e) {
            Log::error('Error in sendSlotFullNotification', [
                'customer_id' => $customer->id ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Critical error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * PERBAIKAN: Method sendMessage dengan handling untuk free package
     */
    public function sendMessage($phoneNumber, $message)
    {
        try {
            Log::info('=== WHATSAPP SEND MESSAGE START ===', [
                'phone_original' => $phoneNumber,
                'message_length' => strlen($message)
            ]);

            // Validasi input
            if (empty($phoneNumber) || empty($message) || !$this->token) {
                return ['success' => false, 'error' => 'Invalid input or missing token'];
            }

            // Format nomor telepon
            $formattedPhone = $this->formatPhoneNumber($phoneNumber);
            
            Log::info('📱 Sending WhatsApp message', [
                'phone_formatted' => $formattedPhone,
                'message_preview' => substr($message, 0, 50) . '...'
            ]);

            // PERBAIKAN: Gunakan parameter yang sesuai untuk free package
            $payload = [
                'target' => $formattedPhone,
                'message' => $message,
                'countryCode' => '62'
            ];

            // PERBAIKAN: Tambahan untuk free package (jika diperlukan)
            // Beberapa provider free membutuhkan parameter tambahan
            if (config('services.fonnte.is_free_package', true)) {
                // Untuk free package, hindari formatting markdown yang berlebihan
                $payload['message'] = $this->simplifyMessageForFreePackage($message);
            }

            $response = Http::withHeaders([
                'Authorization' => $this->token,
            ])
            ->timeout(30)
            ->post($this->baseUrl . '/send', $payload);

            if ($response->successful()) {
                $responseData = $response->json();
                
                // PERBAIKAN: Check response status dari API
                if (isset($responseData['status']) && !$responseData['status']) {
                    $reason = $responseData['reason'] ?? 'Unknown error';
                    
                    Log::warning('⚠️ API returned status false', [
                        'phone' => $formattedPhone,
                        'reason' => $reason,
                        'response' => $responseData
                    ]);
                    
                    // Jika karena free package, coba kirim pesan yang lebih sederhana
                    if (strpos(strtolower($reason), 'free package') !== false) {
                        return $this->sendSimplifiedMessage($formattedPhone, $message);
                    }
                    
                    return [
                        'success' => false,
                        'error' => 'API Error: ' . $reason
                    ];
                }
                
                Log::info('✅ WhatsApp message sent successfully', [
                    'phone' => $formattedPhone,
                    'response_status' => $response->status(),
                    'api_status' => $responseData['status'] ?? 'unknown'
                ]);
                
                return ['success' => true, 'data' => $responseData];
            } else {
                $errorBody = $response->body();
                $statusCode = $response->status();
                
                Log::error('❌ Failed to send WhatsApp message', [
                    'phone' => $formattedPhone,
                    'status_code' => $statusCode,
                    'response_body' => $errorBody
                ]);
                
                return [
                    'success' => false, 
                    'error' => 'HTTP ' . $statusCode . ': ' . $errorBody
                ];
            }
        } catch (\Exception $e) {
            Log::error('🚨 WhatsApp service exception', [
                'phone' => $phoneNumber ?? 'unknown',
                'error_message' => $e->getMessage(),
                'error_class' => get_class($e)
            ]);
            
            return ['success' => false, 'error' => get_class($e) . ': ' . $e->getMessage()];
        }
    }

    /**
     * PERBAIKAN: Kirim pesan yang sangat sederhana untuk free package
     */
    private function sendSimplifiedMessage($phoneNumber, $originalMessage)
    {
        try {
            Log::info('🔄 Trying simplified message for free package', [
                'phone' => $phoneNumber
            ]);

            // Pesan yang sangat sederhana tanpa formatting
            $simpleMessage = "Slot reservasi penuh. Silakan pilih tanggal lain atau hubungi bengkel. Terima kasih.";

            $response = Http::withHeaders([
                'Authorization' => $this->token,
            ])
            ->timeout(30)
            ->post($this->baseUrl . '/send', [
                'target' => $phoneNumber,
                'message' => $simpleMessage,
                'countryCode' => '62'
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                
                if (isset($responseData['status']) && $responseData['status']) {
                    Log::info('✅ Simplified message sent successfully', [
                        'phone' => $phoneNumber
                    ]);
                    return ['success' => true, 'data' => $responseData];
                } else {
                    Log::warning('⚠️ Simplified message also failed', [
                        'phone' => $phoneNumber,
                        'response' => $responseData
                    ]);
                    return [
                        'success' => false,
                        'error' => 'Even simplified message failed: ' . ($responseData['reason'] ?? 'Unknown')
                    ];
                }
            }

            return ['success' => false, 'error' => 'HTTP error on simplified message'];

        } catch (\Exception $e) {
            Log::error('❌ Error sending simplified message', [
                'error' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => 'Simplified message exception: ' . $e->getMessage()];
        }
    }

    /**
     * PERBAIKAN: Sederhanakan pesan untuk free package
     */
    private function simplifyMessageForFreePackage($message)
    {
        // Hapus semua formatting markdown
        $simplified = $message;
        $simplified = str_replace(['*', '_', '~', '```'], '', $simplified);
        $simplified = preg_replace('/[🚫📅🔧✅🎉📋💡📞⏰❗🔍🚗💰❓]/u', '', $simplified);
        
        // Batasi panjang pesan (free package biasanya ada limit)
        if (strlen($simplified) > 300) {
            $simplified = substr($simplified, 0, 297) . '...';
        }
        
        return trim($simplified);
    }

    /**
     * Format nomor telepon
     */
    private function formatPhoneNumber($phoneNumber)
    {
        if (empty($phoneNumber)) {
            throw new \InvalidArgumentException('Phone number cannot be empty');
        }

        // Hapus semua karakter non-digit
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        if (empty($phoneNumber)) {
            throw new \InvalidArgumentException('Phone number contains no digits');
        }

        // Jika dimulai dengan 0, ganti dengan 62
        if (substr($phoneNumber, 0, 1) === '0') {
            $phoneNumber = '62' . substr($phoneNumber, 1);
        }
        
        // Jika belum dimulai dengan 62, tambahkan
        if (substr($phoneNumber, 0, 2) !== '62') {
            $phoneNumber = '62' . $phoneNumber;
        }
        
        return $phoneNumber;
    }

    /**
     * Template pesan untuk status Proses (disederhanakan)
     */
    public function sendProcessNotification($reservation)
    {
        $customerName = $reservation->customer->name;
        $vehicleName = $reservation->vehicle->name;
        $plateNumber = $reservation->vehicle->plate_number;
        $reservationDate = date('d/m/Y', strtotime($reservation->reservation_date));
        
        // PERBAIKAN: Pesan lebih sederhana
        $message = "UPDATE STATUS SERVIS\n\n";
        $message .= "Halo {$customerName},\n\n";
        $message .= "Kendaraan: {$vehicleName} ({$plateNumber})\n";
        $message .= "Reservasi: {$reservationDate}\n\n";
        $message .= "Status: SEDANG DIPROSES\n\n";
        $message .= "Kendaraan Anda sedang dikerjakan teknisi kami. Kami akan update setelah selesai.\n\n";
        $message .= "Terima kasih!";

        return $this->sendMessage($reservation->customer->phone, $message);
    }

    /**
     * Template pesan untuk status Selesai (disederhanakan)
     */
    public function sendFinishNotification($reservation)
    {
        $customerName = $reservation->customer->name;
        $vehicleName = $reservation->vehicle->name;
        $plateNumber = $reservation->vehicle->plate_number;
        $reservationDate = date('d/m/Y', strtotime($reservation->reservation_date));
        
        // PERBAIKAN: Pesan lebih sederhana
        $message = "SERVIS SELESAI\n\n";
        $message .= "Halo {$customerName},\n\n";
        $message .= "Servis selesai untuk:\n";
        $message .= "Kendaraan: {$vehicleName} ({$plateNumber})\n";
        $message .= "Reservasi: {$reservationDate}\n\n";
        $message .= "Kendaraan siap diambil.\n";
        $message .= "Jam operasional: 08.00-17.00 WIB\n\n";
        $message .= "Terima kasih!";

        return $this->sendMessage($reservation->customer->phone, $message);
    }

    /**
     * Template pesan konfirmasi reservasi baru (disederhanakan)
     */
    public function sendReservationConfirmation($reservation)
    {
        $customerName = $reservation->customer->name;
        $vehicleName = $reservation->vehicle->name;
        $plateNumber = $reservation->vehicle->plate_number;
        $reservationDate = date('d/m/Y', strtotime($reservation->reservation_date));
        $reservationTime = date('H:i', strtotime($reservation->reservation_time));
        
        // PERBAIKAN: Pesan lebih sederhana
        $message = "KONFIRMASI RESERVASI\n\n";
        $message .= "Halo {$customerName},\n\n";
        $message .= "Reservasi berhasil:\n\n";
        $message .= "Kendaraan: {$vehicleName}\n";
        $message .= "No. Polisi: {$plateNumber}\n";
        $message .= "Tanggal: {$reservationDate}\n";
        $message .= "Waktu: {$reservationTime} WIB\n";
        $message .= "Keluhan: {$reservation->vehicle_complaint}\n\n";
        $message .= "Mohon datang tepat waktu.\n\n";
        $message .= "Terima kasih!";

        return $this->sendMessage($reservation->customer->phone, $message);
    }

    /**
     * Template pesan konfirmasi produk (disederhanakan)
     */
    public function sendProductConfirmation($reservation, $products = [], $additionalProducts = [])
    {
        $customerName = $reservation->customer->name;
        $vehicleName = $reservation->vehicle->name;
        $plateNumber = $reservation->vehicle->plate_number;
        $reservationDate = date('d/m/Y', strtotime($reservation->reservation_date));
        
        // PERBAIKAN: Pesan lebih sederhana dan singkat
        $message = "HASIL PENGECEKAN\n\n";
        $message .= "Halo {$customerName},\n\n";
        $message .= "Kendaraan: {$vehicleName} ({$plateNumber})\n";
        $message .= "Reservasi: {$reservationDate}\n\n";
        
        $message .= "Komponen yang perlu diganti:\n\n";
        
        // Gabungkan produk dan batasi hanya 3 item pertama untuk menghemat karakter
        $allProducts = array_merge($products, $additionalProducts);
        $totalPrice = 0;
        $maxItems = min(3, count($allProducts));
        
        for ($i = 0; $i < $maxItems; $i++) {
            $product = $allProducts[$i];
            $price = $product['price'] ?? 0;
            $totalPrice += $price;
            $message .= ($i + 1) . ". {$product['name']}\n";
            $message .= "   Rp " . number_format($price, 0, ',', '.') . "\n";
        }
        
        if (count($allProducts) > 3) {
            $message .= "\n(Dan " . (count($allProducts) - 3) . " item lainnya)\n";
            // Hitung total semua item
            for ($i = 3; $i < count($allProducts); $i++) {
                $totalPrice += ($allProducts[$i]['price'] ?? 0);
            }
        }
        
        $message .= "\nTotal: Rp " . number_format($totalPrice, 0, ',', '.') . "\n\n";
        $message .= "Setuju lanjut perbaikan?\n";
        $message .= "Balas: SETUJU / TIDAK / TANYA\n\n";
        $message .= "Terima kasih!";

        return $this->sendMessage($reservation->customer->phone, $message);
    }

    /**
     * Get Indonesian day name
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