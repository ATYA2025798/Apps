<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class PushDeviceController extends Controller
{
    /** Register this phone for push notifications (collectors and subscribers). A phone belongs to whoever signed in on it last. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['installation_id' => ['required', 'string', 'max:191']]);
        $session = $request->user()->currentAccessToken();
        $sessionId = $session instanceof PersonalAccessToken ? $session->getKey() : null;

        PushDevice::query()->updateOrCreate(['installation_id' => $data['installation_id']], [
            'user_id' => $request->user()->id,
            'personal_access_token_id' => $sessionId,
        ]);
        if ($sessionId !== null) {
            // Firebase renewed the id: the old one of the same phone is dead.
            PushDevice::query()->where('personal_access_token_id', $sessionId)->where('installation_id', '!=', $data['installation_id'])->delete();
        }

        return response()->json(['message' => 'ok']);
    }
}
