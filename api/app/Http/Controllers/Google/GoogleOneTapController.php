<?php

namespace App\Http\Controllers\Google;

use Exception;
use Google\Client;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Google\GoogleOneTapRequest;

class GoogleOneTapController extends Controller
{
    public function __invoke(GoogleOneTapRequest $request)
    {
        if ($_COOKIE['g_csrf_token'] !== $request->input('g_csrf_token')) {
            return response()->json(['message' => 'Failed to validate csrf-token.'], 500);
        }

        $token = $request->input('credential');
        $client = new Client(['client_id' => config('services.google.client_id')]);
        $payload = $client->verifyIdToken($token);

        if ($payload) {
            $user = User::where('email', $payload['email'])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $payload['name'],
                    'email' => $payload['email'],
                    'password' => bcrypt(Str::random(10))
                ]);

                $user->groups()->sync(config('my-stock-dna.default_user_group'));
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->away('/');
        } else {
            return response()->json(['message' => 'Failed to logged in.'], 500);
        }
    }
}
