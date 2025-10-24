<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Cart;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\ItemCampaign;
use Illuminate\Support\Facades\Validator;
use Log;

class CartController extends Controller
{
    public function get_carts(Request $request)
    {
        // $validator = Validator::make($request->all(), [
        //     'guest_id' => $request->user ? 'nullable' : 'required',

        // ]);

        // if ($validator->fails()) {
        //     return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        // }
        $user_id = $request->user()->id;
        $carts = Cart::where('user_id', $user_id)->get();

        // $is_guest = $request->user ? 0 : 1;
        // Log::info($carts);
        $cartsByStore = $carts->groupBy('store_id')
        ->map(function($group, $storeId) {
            return [
                'store_id' => $storeId,
                'store_name' => $group->first()->store_name,
                'carts' => $group->map(function($cart) { 
                    return [
                        'id' => $cart->id,
                        'variation' => $cart->variation,
                        'variation_index'   => $cart->variation_index,
                        'option_index' => $cart->option_index,
                        'quantity' => $cart->quantity,
                        'item_name' => $cart->item_name
                    ];
                })->values()->all()
            ];
        })->values()->all();

        return response()->json($cartsByStore, 200);
    }

    public function add_to_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|integer',
            'variation' => 'required|integer',
            'option' => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user()->id;
        // $is_guest = $request->user ? 0 : 1;
        $item = Item::find($request->item_id);


        $cart = Cart::where('item_id',$request->item_id)->where('user_id', $user_id)->first();

        if ($cart && $cart->variation_index == $request->variation) {

            return response()->json([
                'errors' => [
                    ['code' => 'cart_item', 'message' => translate('messages.Item_already_exists')]
                ]
            ], 403);
        }

        if($item->maximum_cart_quantity && ($request->quantity>$item->maximum_cart_quantity)){
            return response()->json([
                'errors' => [
                    ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                ]
            ], 403);
        }

        $cart = new Cart();
        $cart->user_id = $request->user()->id;
        // $cart->module_id = $request->header('moduleId');
        $cart->item_id = $request->item_id;
        // $cart->is_guest = $is_guest;
        $cart->add_on_ids = isset($request->add_on_ids)?json_encode($request->add_on_ids):json_encode([]);
        $cart->add_on_qtys = isset($request->add_on_qtys)?json_encode($request->add_on_qtys):json_encode([]);
        // $cart->item_type = $request->model;
        // $cart->price = $request->price;
        $cart->quantity = $request->quantity;
        $cart->store_id = $item->store_id;
        $cart->store_name = Store::find($item->store_id)->name;
        $cart->user_name = User::find($request->user()->id)->f_name;
        $cart->variation = $item->variations;
        $cart->variation_index = $request->variation;
        $cart->option_index = $request->option;
        $cart->item_name = $item->name;
        $cart->price = $item->variations[$request->variation]['options'][$request->option]['price'];
        $cart->save();

        $item->carts()->save($cart);

        // $carts = Cart::where('user_id', $request->user_id)->get()
        // ->map(function ($data) {
        //     $data->add_on_ids = json_decode($data->add_on_ids,true);
        //     $data->add_on_qtys = json_decode($data->add_on_qtys,true);
        //     $data->variation = json_decode($data->variation,true);
		// 	$data->item = Helpers::cart_product_data_formatting($data->item, $data->variation,$data->add_on_ids,
        //     $data->add_on_qtys, false, app()->getLocale());
        //     return $data;
		// });
        return response()->json($cart, 200);
    }

    public function update_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'variation' => 'required',
            'quantity' => 'required|integer|min:1',
        ]);

        Log::info("cart_id ".$request->cart_id);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $cart = Cart::where("id", $request->cart_id)->first();

        // if($item->maximum_cart_quantity && ($request->quantity>$item->maximum_cart_quantity)){
        //     return response()->json([
        //         'errors' => [
        //             ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
        //         ]
        //     ], 403);
        // }

        if($cart === null) {
            return response()->json([
                'errors' => [
                    ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                ]
            ], 403);
        };
        if($cart) {
        $cart->quantity = $request->quantity;
        $cart->variation_index = $request->variation;
        $cart->option_index = $request->option;
        $cart->save();
        return response()->json($cart, 200);
        }

        // $carts = Cart::where('user_id', $request->user_id)->get()
        // ->map(function ($data) {
        //     $data->add_on_ids = json_decode($data->add_on_ids,true);
        //     $data->add_on_qtys = json_decode($data->add_on_qtys,true);
        //     $data->variation = json_decode($data->variation,true);
		// 	$data->item = Helpers::cart_product_data_formatting($data->item, $data->variation,$data->add_on_ids,
        //     $data->add_on_qtys, false, app()->getLocale());
        //     return $data;
		// });
    }

    public function remove_cart_item(Request $request, $cart_id)
    {

        $user_id = $request->user()->id;
        $cart = Cart::find($cart_id);
        $cart?->delete();

        $carts = Cart::where('user_id', $user_id)->get();

        // $is_guest = $request->user ? 0 : 1;
        // Log::info($carts);
        $cartsByStore = $carts->groupBy('store_id')
        ->map(function($group, $storeId) {
            return [
                'store_id' => $storeId,
                'store_name' => $group->first()->store_name,
                'carts' => $group->map(function($cart) { 
                    return [
                        'id' => $cart->id,
                        'variation' => $cart->variation,
                        'variation_index'   => $cart->variation_index,
                        'quantity' => $cart->quantity,
                        'item_name' => Item::find($cart->item_id)->name
                    ];
                })->values()->all()
            ];
        })->values()->all();

        return response()->json($cartsByStore, 200);
    }

    public function remove_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user ? $request->user->id : $request['guest_id'];
        $is_guest = $request->user ? 0 : 1;

        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->where('module_id',$request->header('moduleId'))->get();

        foreach($carts as $cart){
            $cart?->delete();
        }


        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->where('module_id',$request->header('moduleId'))->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variation = json_decode($data->variation,true);
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variation,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            return $data;
		});
        return response()->json($carts, 200);
    }
}
