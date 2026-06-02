<?php

namespace App\Enums;

enum PartnerCode: string
{
    use EnumHelpers;

    case SIGNAL_ACCOUNT = 'signal-account';
    case PORTFOLIO = 'portfolio';
    case DARWIN_PORTFOLIO_GROUP = 'darwin-portfolio-group';
    case DARWIN_PORTFOLIO = 'darwin-portfolio-version';
    case GROUP = 'group';
}
