<?php

namespace App\Http\Resources\SnapTrade;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SnaptradeConnectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $snaptradeUser = $this->snaptradeUser;

        return [
            'connection_id' => $this->connection_id,
            'snaptrade_connection_id' => $this->snaptrade_connection_id,
            'account_id' => $this->userAccounts->first()?->account_id,
            'account_name' => $this->userAccounts->first()?->name,
            'institution_account_id' => $this->userAccounts->first()?->institution_account_id,
            'snaptrade_user_id' => $snaptradeUser->snaptrade_user_id,
            'snaptrade_user_secret' => $snaptradeUser->getRawOriginal('snaptrade_user_secret'),
        ];
    }
}
