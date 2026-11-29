<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * Save/refresh the caller's FCM device token. Works for any Sanctum-
     * authenticated model (User or Client) since both carry the same
     * fcm_token / fcm_token_updated_at columns.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token'    => ['required', 'string'],
            'platform' => ['required', 'string', 'in:android,ios'],
        ]);

        $request->user()->update([
            'fcm_token'            => $data['token'],
            'fcm_token_updated_at' => now(),
        ]);

        return response()->json(['message' => 'Device token saved.']);
    }
}
