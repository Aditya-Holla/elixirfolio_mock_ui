<?php

namespace App\Models\DarwinPortfolio\Group;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DarwinPortfolioGroupOptimizationCache extends Model
{
    use HasFactory;

    protected $fillable = ['optimization_cache_key', 'latest_run_cache_key', 'darwin_portfolio_group_id'];
}
