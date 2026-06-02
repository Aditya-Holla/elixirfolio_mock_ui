<?php

namespace App\Services\InteractiveBroker;

use Illuminate\Http\Request;
use App\Events\IBFrontend\UIAccountDetails;
use App\Models\IBGateway\Account\IbUserAccount;

class AccountDetails
{
    public function handle(Request $request): array
    {
        $data = $request->all();
        $accountDetails = $data['account_details'] ?? [];

        $accountId = $accountDetails['account_id'] ?? null;
        $netLiquidation = $accountDetails['net_liquidation'] ?? null;
        $cash = $accountDetails['cash'] ?? null;

        if ($accountId && $netLiquidation !== null && $cash !== null) {
            IbUserAccount::where('account_id', $accountId)
                ->update([
                    'net_liquidation' => $netLiquidation,
                    'cash' => $cash,
                    'details_reported_at' => now(),
                ]);
        }

        broadcast(new UIAccountDetails($data));

        return [
            'status' => 'account details received',
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
