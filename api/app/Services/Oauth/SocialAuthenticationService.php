<?php

namespace App\Services\Oauth;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class SocialAuthenticationService
{
    protected $provider;
    protected $providerUser;

    public function __construct($providerUser)
    {
        $this->providerUser = $providerUser;
    }

    public function handleCallback()
    {
        $user = User::where('email', $this->providerUser->email)->first();

        if (!$user) {
            $user = User::create([
                'name' => $this->providerUser->name,
                'email' => $this->providerUser->email,
                'password' => bcrypt(Str::random(10))
            ]);

            $user->groups()->sync(config('my-stock-dna.default_user_group'));
        }

        Auth::login($user, true);

        Session()->regenerate();

        return $user;
    }
}
