<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ShippingService;
use App\Models\ShippingServiceLocation;
use Log;

class ShippingServiceController extends Controller
{
    public function index()
    {
        $cols = ['id', 'service_name', 'shipping_price_type', 'origin_zip', 'processing_time', 'status', 'created_at', 'updated_at', 'store_id'];
        $services = ShippingService::where('status', 1)->select($cols)->with(['locations' => function($q) {
            $q->select(['id', 'shipping_service_id', 'location_name', 'shipping_service_option', 'charge_type', 'one_item', 'additional_item']);
        }])->get();

        return response()->json($services);
    }

    public function store(Request $request)
    {
        Log::info("Request Request: ".json_encode($request->all()));
        $data = $request->validate([
            'service_name' => 'required|string|max:255',
            'shipping_price_type' => 'nullable|string',
            'origin_zip' => 'nullable|string',
            'processing_time' => 'nullable|string',
            'locations' => 'nullable|array',
            'status' => 'nullable|integer',
            'store_id' => 'required|integer'
        ]);

        // Do not create duplicate service if the service_name already exists (case-insensitive)
        $existing = ShippingService::whereRaw('LOWER(service_name) = ?', [strtolower($data['service_name'])])->first();
        if ($existing) {
            return response()->json(['error' => 'Service name already exists'], 409);
        }

        $locations = $data['locations'] ?? null;
        unset($data['locations']);

        $service = ShippingService::create($data);

        if ($locations && is_array($locations)) {
            foreach ($locations as $loc) {
                $service->locations()->create([
                    'location_name' => $loc['location'] ?? null,
                    'shipping_service_option' => $loc['service'] ?? null,
                    'charge_type' => $loc['charge_type'] ?? null,
                    'one_item' => $loc['one_item'] ?? null,
                    'additional_item' => $loc['additional_item'] ?? null,
                ]);
            }
        }

        return response()->json($service->load('locations'), 201);
    }

    public function show($id)
    {
        $services = ShippingService::with('locations')->where('store_id', $id)->get();

        if ($services->isEmpty()) return response()->json(['error' => 'Not found'], 404);
        return response()->json(data: $services);
    }



    public function update(Request $request, $id)
    {
        $s = ShippingService::find($id);
        if (!$s) return response()->json(['error' => 'Not found'], 404);

        $data = $request->validate([
            'service_name' => 'sometimes|required|string|max:255',
            'shipping_price_type' => 'nullable|string',
            'origin_zip' => 'nullable|string',
            'processing_time' => 'nullable|string',
            'locations' => 'nullable|array',
            'status' => 'nullable|integer',
        ]);

        $locations = $data['locations'] ?? null;
        unset($data['locations']);

        $s->update($data);

        if (is_array($locations)) {
            // simple sync: delete existing and recreate
            $s->locations()->delete();
            foreach ($locations as $loc) {
                $s->locations()->create([
                    'location_name' => $loc['location'] ?? null,
                    'shipping_service_option' => $loc['service'] ?? null,
                    'charge_type' => $loc['charge_type'] ?? null,
                    'one_item' => $loc['one_item'] ?? null,
                    'additional_item' => $loc['additional_item'] ?? null,
                ]);
            }
        }

        return response()->json($s->load('locations'));
    }

    public function destroy($id)
    {
        $s = ShippingService::find($id);
        if (!$s) return response()->json(['error' => 'Not found'], 404);
        $s->delete();
        return response()->json(['success' => true]);
    }

    /**
     * Delete a single shipping service location by id.
     */
    public function destroyLocation($id)
    {
        $loc = ShippingServiceLocation::find($id);
        if (!$loc) return response()->json(['error' => 'Location not found'], 404);
        $loc->delete();
        return response()->json(['success' => true]);
    }
}
