<?php

namespace App\Enums;

enum EngineVersionCode: string
{
    use EnumHelpers;

    case VERSION_4 = '4';
    case VERSION_5 = '5';
}
