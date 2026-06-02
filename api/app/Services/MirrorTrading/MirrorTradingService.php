<?php

namespace App\Services\MirrorTrading;

use App\Enums\PartnerCode;
use App\Enums\PlayerLevel;
use App\Services\MirrorTrading\MirrorTrading;

class MirrorTradingService
{
    private $mirrorTrading;

    public function __construct()
    {
        $this->mirrorTrading = new MirrorTrading();
    }

    public function getPlayersFields($playerType, $playerIds)
    {
        return $this->mirrorTrading->post('/players-fields', [
            'type' => $playerType,
            'ids' => $playerIds
        ]);
    }

    public function getTickersFields($symbols)
    {
        return $this->mirrorTrading->post(
            "/tickers-fields",
            ['symbols' => $symbols],
        );
    }

    public function getPlayersWithFields($entitiesMap, $entityType, $idType)
    {
        $type = [
            PartnerCode::PORTFOLIO->value => PlayerLevel::LEVEL1->value,
            PartnerCode::SIGNAL_ACCOUNT->value => PlayerLevel::LEVEL0->value
        ];

        return (new MirrorTrading())
            ->get('/players', [
                'type' => $type[$entityType],
                'filter[id]' => $entitiesMap->pluck($idType)->implode(','),
                'secret' => config('my-stock-dna.platform_secret')
            ])['data'];
    }
}
