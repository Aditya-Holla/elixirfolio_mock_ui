<?php

namespace App\Http\Controllers\SSO;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use App\Http\Requests\SSO\SsoAuthenticationRequest;

class SsoAuthenticationController extends Controller
{
    public function __invoke(SsoAuthenticationRequest $request)
    {
        $user = auth()->user();
        $timestamp = (int) (microtime(true) * 1000);
        $payload = [
            'email' => $user->email,
            'user_id' => $user->id,
            'full_name' => $user->name,
            'timestamp' => $timestamp,
            'signature' => hash_hmac('sha256', "{$user->email}|{$user->id}|{$timestamp}", config('services.supabase.sso_shared_secret')),
        ];

        $authBridgeUrl = match ($request->app_type) {
            'elf' => config('services.supabase.elf_auth_bridge_url'),
            'guru' => config('services.supabase.guru_auth_bridge_url'),
        };

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($authBridgeUrl, $payload);

        return response()->json([
            'forwarded' => true,
            'status' => $response->status(),
            'data' => $response->json(),
        ], $response->status());
    }
}
