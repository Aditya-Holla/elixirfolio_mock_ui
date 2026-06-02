<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\InteractiveBrokerGateway\GenerateAuthTokenRequest;

class GenerateAuthTokenController extends Controller
{
    public function store(GenerateAuthTokenRequest $request)
    {
        $user = auth()->user() ?? User::findOrFail($request->input('user_id'));

        $token = $user->createToken('auth-token');

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
            ]
        ], 201);
    }
}
