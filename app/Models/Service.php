<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'service_date',
        'next_service_date',
        'status',
        'note',
        'fee',
        'mechanic_id',
        'additional_mechanics',
    ];

    protected $casts = [
        'additional_mechanics' => 'array',
        'service_date' => 'date',
        'next_service_date' => 'date',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function mechanic()
    {
        return $this->belongsTo(Mechanic::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Get total count of mechanics (main + additional)
     */
    public function getTotalMechanicsCount()
    {
        $count = 0;
        
        // Count main mechanic
        if ($this->mechanic_id) {
            $count++;
        }
        
        // Count additional mechanics
        if ($this->additional_mechanics && is_array($this->additional_mechanics)) {
            $count += count($this->additional_mechanics);
        }
        
        return $count;
    }

    /**
     * Get all mechanics (main + additional) as collection
     */
    public function getAllMechanics()
    {
        $mechanics = collect([]);
        
        // Add main mechanic
        if ($this->mechanic) {
            $mechanics->push([
                'id' => $this->mechanic->id,
                'name' => $this->mechanic->name,
                'type' => 'main'
            ]);
        }
        
        // Add additional mechanics
        if ($this->additional_mechanics && is_array($this->additional_mechanics)) {
            foreach ($this->additional_mechanics as $mechanic) {
                $mechanics->push([
                    'id' => $mechanic['id'],
                    'name' => $mechanic['name'],
                    'type' => 'additional'
                ]);
            }
        }
        
        return $mechanics;
    }

    /**
     * Get mechanics names as string
     */
    public function getMechanicsNamesAttribute()
    {
        $names = [];
        
        if ($this->mechanic) {
            $names[] = $this->mechanic->name . ' (Utama)';
        }
        
        if ($this->additional_mechanics && is_array($this->additional_mechanics)) {
            foreach ($this->additional_mechanics as $mechanic) {
                $names[] = $mechanic['name'] . ' (Tambahan)';
            }
        }
        
        return implode(', ', $names);
    }
}