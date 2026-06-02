<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTrading;
use Symfony\Component\HttpFoundation\Response;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        try {
            return (new MirrorTrading())->get("/vendors");
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to fetch vendors.'], $e->getCode());
        }
    }
}
