<?php

namespace App\Enums;

enum PlayerLevel: string
{
    use EnumHelpers;

    case LEVEL0 = 'L0';
    case LEVEL1 = 'L1';
}
