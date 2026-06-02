<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Http\Resources\Trading\CustodianResource;
use App\Models\IBGateway\Custodian;

class CustodianController extends Controller
{
    public function __invoke()
    {
        $custodians = Custodian::query()
            ->orderBy('name')
            ->get();

        return CustodianResource::collection($custodians);
    }
}
