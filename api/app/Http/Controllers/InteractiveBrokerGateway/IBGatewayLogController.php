<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Events\IBFrontend\IBGatewayLog;

class IBGatewayLogController extends Controller
{
    public function __invoke(Request $request)
    {
        broadcast(new IBGatewayLog($request->all()));
    }
}
