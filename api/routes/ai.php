<?php

use App\Mcp\Servers\MyStockDnaServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/mystockdna', MyStockDnaServer::class)->middleware('auth:sanctum');
