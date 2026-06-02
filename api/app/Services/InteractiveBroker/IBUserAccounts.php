<?php

namespace App\Services\InteractiveBroker;

use Illuminate\Http\Request;
use App\Events\IBFrontend\UIIbUserAccounts;
use App\Models\IBGateway\Account\IbUserAccount;
use App\Models\IBGateway\Connection\Connection;

class IBUserAccounts
{
    public function handle(Request $request): array
    {
        $data = $request->all();

        $connectionId = $data['accounts']['connection_id'];
        $userId = $data['accounts']['user_id'];
        $accounts = $data['accounts']['accounts'];

        foreach ($accounts as $account) {
            if ($account['account_id'] === 'All') {
                continue;
            }

            IbUserAccount::updateOrCreate(
                [
                    'account_id' => $account['account_id'],
                    'connection_id' => $connectionId,
                ],
                [
                    'net_liquidation' => $account['net_liquidation'],
                    'cash' => $account['cash'],
                    'details_reported_at' => now(),
                ]
            );
        }

        $dbAccounts = Connection::with('accounts')->find($connectionId);

        broadcast(new UIIbUserAccounts($dbAccounts, $userId, $connectionId));

        return [
            'status' => 'account details received',
            'timestamp' => now()->toIso8601String(),
            'data' => $request->all(),
        ];
    }
}
