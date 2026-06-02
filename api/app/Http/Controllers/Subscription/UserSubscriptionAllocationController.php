<?php

namespace App\Http\Controllers\Subscription;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\Allocation\PlayersAllocationsJob;
use App\Jobs\Allocation\UpdateSubscribedEntityFrequencyJob;
use App\Http\Requests\Subscription\UserSubscriptionAllocationRequest;

class UserSubscriptionAllocationController extends Controller
{
    public function update(UserSubscriptionAllocationRequest $request)
    {
        $user = null;
        if ($id = $request->input('user_id')) {
            $user = User::findOrFail($id);
        }

        UpdateSubscribedEntityFrequencyJob::dispatch()
            ->chain([
                new PlayersAllocationsJob($request->input('frequency'), $user)
            ]);
    }
}
