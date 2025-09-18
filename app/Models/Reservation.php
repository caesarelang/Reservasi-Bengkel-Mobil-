<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'package_id',
        'vehicle_id',
        'vehicle_complaint',
        'reservation_date',
        'reservation_time',
        'reservation_origin',
        'package_detail',
        'created_at',
        'updated_at'
    ];

    /**
     * PERBAIKAN CASTING - Pastikan package_detail di-cast sebagai JSON
     * JIKA menggunakan casting ini, maka di controller JANGAN gunakan json_encode()
     */
    protected $casts = [
        'package_detail' => 'json',
        'reservation_date' => 'date',
        'reservation_time' => 'datetime:H:i:s'
    ];

    // Relationships
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function service()
    {
        return $this->hasOne(Service::class);
    }

    /**
     * Accessor untuk mendapatkan package_detail sebagai array
     * Dengan casting JSON, ini sudah otomatis, tapi untuk safety
     */
    public function getPackageDetailAttribute($value)
    {
        // Jika value masih string (data lama yang rusak)
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            // Jika masih string setelah decode pertama (double encoded)
            if (is_string($decoded)) {
                return json_decode($decoded, true);
            }
            return $decoded;
        }
        
        // Jika sudah array, return as is
        return $value;
    }

    /**
     * Mutator untuk memastikan package_detail disimpan dengan benar
     */
    public function setPackageDetailAttribute($value)
    {
        // Jika casting JSON aktif, Laravel akan otomatis encode
        // Jadi kita cukup assign array
        if (is_array($value)) {
            $this->attributes['package_detail'] = json_encode($value);
        } elseif (is_string($value)) {
            // Jika sudah string JSON yang valid
            $this->attributes['package_detail'] = $value;
        }
    }
}