<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\OptimizeDarwinTool;
use App\Mcp\Tools\OptimizeEntityDetailsTool;
use App\Mcp\Tools\PlayerTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('My Stock Dna Server')]
#[Version('0.0.1')]
#[Instructions('Instructions describing how to use the server and its features.')]
class MyStockDnaServer extends Server
{
    protected array $tools = [
        OptimizeDarwinTool::class,
        OptimizeEntityDetailsTool::class,
        PlayerTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
