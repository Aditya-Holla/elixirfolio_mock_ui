<?php

namespace App\Services\InteractiveBroker;

use Illuminate\Http\Request;
use App\Events\IBFrontend\PositionsReceived;
use App\Models\IBGateway\Account\IbUserAccount;
use Illuminate\Support\Collection;

class AccountPositions
{
    public function handle(Request $request): array
    {
        $data = $request->all();
        $positions = $data['positions'] ?? [];

        // Group positions by account_id and persist to DB
        collect($positions)
            ->groupBy('account_id')
            ->each(function (Collection $accountPositions, string $accountId) {
                IbUserAccount::where('account_id', $accountId)
                    ->update(['positions' => $accountPositions->values()->toArray()]);
            });

        // Broadcast positions back to the frontend
        broadcast(new PositionsReceived($data));

        return [
            'status' => 'positions got',
            'timestamp' => now()->toIso8601String(),
            'data' => $data,
        ];
    }
}
