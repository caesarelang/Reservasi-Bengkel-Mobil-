<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Mechanic;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Service  $service
     * @return \Illuminate\Http\Response
     */
    public function show(Service $service)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Service  $service
     * @return \Illuminate\Http\Response
     */
    public function edit(Service $service)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Service  $service
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Service $service)
    {
        // Validasi input
        $request->validate([
            'mechanic_id' => 'nullable|exists:mechanics,id',
            'additional_mechanics' => 'nullable|array',
            'additional_mechanics.*' => 'exists:mechanics,id',
            'status' => 'nullable|string',
            'note' => 'nullable|string',
            'fee' => 'nullable|numeric',
            'next_service_date' => 'nullable|date',
        ]);

        $data = $request->except('_token');
        
        // Handle status dan service_date
        if ($request->status != 'Pending') {
            $data['service_date'] = date("Y-m-d");
        }

        // Handle additional mechanics dengan benar
        if ($request->has('additional_mechanics') && is_array($request->additional_mechanics)) {
            // Filter mechanic_id dari additional_mechanics untuk menghindari duplikasi
            $additionalMechanics = array_filter($request->additional_mechanics, function($mechanicId) use ($request) {
                return $mechanicId != $request->mechanic_id;
            });
            
            if (!empty($additionalMechanics)) {
                // Ambil data lengkap mechanic untuk disimpan
                $mechanicsData = Mechanic::whereIn('id', $additionalMechanics)->get()->map(function($mechanic) {
                    return [
                        'id' => $mechanic->id,
                        'name' => $mechanic->name,
                    ];
                })->toArray();
                
                $data['additional_mechanics'] = $mechanicsData;
            } else {
                $data['additional_mechanics'] = null;
            }
        } else {
            $data['additional_mechanics'] = null;
        }

        $update = $service->update($data);
        $redirect = "service";
        
        if ($update) {
            if ($request->has('ref')) {
                $redirect = $request->ref;
            }
            return redirect($redirect)->with('flash-success', 'Data berhasil diperbarui');
        } else {
            return redirect($redirect)->with('flash-error', 'Data gagal diperbarui');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Service  $service
     * @return \Illuminate\Http\Response
     */
    public function destroy(Service $service)
    {
        //
    }

    // additional

    public function update_status(Request $request, Service $service)
    {
        $data['status'] = $request->status;
        if ($request->status != 'Pending') {
            $data['service_date'] = date("Y-m-d");
        }
        $update = $service->update($data);
        if ($update) {
            return redirect($request->ref)->with('flash-success', 'Data berhasil diperbarui');
        } else {
            return redirect($request->ref)->with('flash-error', 'Data gagal diperbarui');
        }
    }
}