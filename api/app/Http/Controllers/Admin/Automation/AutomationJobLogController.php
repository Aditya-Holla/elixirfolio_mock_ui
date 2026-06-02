<?php

namespace App\Http\Controllers\Admin\Automation;

use App\Http\Controllers\Controller;
use App\Models\Automation\AutomationJobLog;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use App\Http\Resources\Automation\AutomationJobLogResource;
use App\Http\Requests\Admin\Automation\FetchAutomationJobLogsRequest;

class AutomationJobLogController extends Controller
{
    public function index(FetchAutomationJobLogsRequest $request)
    {
        $logs = QueryBuilder::for(AutomationJobLog::class)
            ->with('user')
            ->allowedFilters([
                AllowedFilter::exact('name'),
                AllowedFilter::exact('user_id'),
            ])
            ->allowedSorts(['created_at'])
            ->defaultSort('-created_at')
            ->paginate(request()->input('per_page', 20));

        return AutomationJobLogResource::collection($logs);
    }
}
