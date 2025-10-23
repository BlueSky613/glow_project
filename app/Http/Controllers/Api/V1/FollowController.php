<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Log;

class FollowController extends Controller
{
    /**
     * Follow a store
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function followStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userId = $request->user()->id;
        $storeId = $request->store_id;

        // Check if already following
        $existingFollow = Follow::where('user_id', $userId)
            ->where('store_id', $storeId)
            ->first();

        if ($existingFollow) {
            return response()->json(['message' => translate('messages.already_following')], 409);
        }

        // Create follow record
        $follow = new Follow();
        $follow->user_id = $userId;
        $follow->store_id = $storeId;
        $follow->save();

        return response()->json(['message' => translate('messages.successfully_followed')], 200);
    }

    /**
     * Unfollow a store
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function unfollowStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userId = $request->user()->id;
        $storeId = $request->store_id;

        // Check if following
        $follow = Follow::where('user_id', $userId)
            ->where('store_id', $storeId)
            ->first();

        if (!$follow) {
            return response()->json(['message' => translate('messages.not_following')], 404);
        }

        // Delete follow record
        $follow->delete();

        return response()->json(['message' => translate('messages.successfully_unfollowed')], 200);
    }

    /**
     * Get user's followed stores
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFollowedStores(Request $request)
    {
        $userId = $request->user()->id;
        
        $follows = Follow::where('user_id', $userId)
            ->with('store')
            ->get();

        return response()->json($follows, 200);
    }

    public function getFollowers(Request $request)
    {
        $userId = $request->user()->id;
        $store = Store::where('user_id', $userId)->first();

        $followers = Follow::where('store_id', $store->id)
            ->with('user')
            ->get();


        return response()->json($followers, 200);
    }

    /**
     * Check if user is following a store
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function isFollowing(Request $request, $store_id)
    {
        $userId = $request->user()->id;

        $isFollowing = Follow::where('user_id', $userId)
            ->where('store_id', $store_id)
            ->exists();

        return response()->json(['is_following' => $isFollowing], 200);
    }
}