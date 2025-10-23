<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Variation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VariationController extends Controller
{
    public function index()
    {
        $variations = Variation::with('details')->get();
        return response()->json($variations, 200);
    }

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $variation = Variation::create([
            'title' => $request->title,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($variation, 201);
    }

    public function destroy($id)
    {
        $variation = Variation::find($id);
        if (!$variation) {
            return response()->json(['message' => 'Variation not found'], 404);
        }
        $variation->delete();
        return response()->json(['message' => 'Variation deleted'], 200);
    }
}
