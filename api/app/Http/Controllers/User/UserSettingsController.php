<?php

namespace App\Http\Controllers\User;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserSettingsRequest;

class UserSettingsController extends Controller
{
    public function store(User $user, UserSettingsRequest $request)
    {
        $user->update([
            'settings' => [
                'view_custom_allocations' => $request->input('view_custom_allocations'),
                'view_umai_portfolios' => $request->input('view_umai_portfolios'),
                'send_allocation_email' => $request->input('send_allocation_email'),
                'trading_access_enabled' => $request->input('trading_access_enabled'),
            ],
        ]);
    }
}
