<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class InteractiveBrokerErrorController extends Controller
{
    public  function __invoke(Request $request)
    {
        $meta = $request->input('meta');

        info(json_encode([
            'code' => $request->input('code'),
            'message' => $request->input('message'),
            'meta' => $meta,
        ]));
    }
}
