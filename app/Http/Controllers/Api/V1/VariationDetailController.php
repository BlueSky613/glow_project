<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\VariationDetail;
use App\Models\Variation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VariationDetailController extends Controller
{
    public function index($variationId)
    {
        $variation = Variation::find($variationId);
        if (!$variation) {
            return response()->json(['message' => 'Variation not found'], 404);
        }
        $details = $variation->details()->get();
        return response()->json($details, 200);
    }

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function store(Request $request, $variationId)
    {
        $variation = Variation::find($variationId);
        if (!$variation) {
            return response()->json(['message' => 'Variation not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $detail = VariationDetail::create([
            'variation_id' => $variationId,
            'title' => $request->title,
        ]);

        return response()->json($detail, 201);
    }

    public function destroy($id)
    {
        $detail = VariationDetail::find($id);
        if (!$detail) {
            return response()->json(['message' => 'Variation detail not found'], 404);
        }
        $detail->delete();
        return response()->json(['message' => 'Variation detail deleted'], 200);
    }
}
