<?php

use App\Http\Controllers\Subscription\OptimizeUserSubscriptionsController;
use App\Http\Controllers\Darwin\User\DarwinSavedOptimizationController;
use App\Http\Controllers\Trading\SnaptradeAccountController;
use App\Http\Controllers\Trading\SnaptradeAccountDetailsController;
use App\Http\Controllers\Trading\SnaptradeAccountDetailsSyncController;
use App\Http\Controllers\Trading\SnaptradeConnectionCallbackController;
use App\Http\Controllers\Trading\SnaptradeConnectionController;
use App\Http\Controllers\Trading\SnaptradeOrdersController;
use App\Http\Controllers\Trading\SnaptradeOrdersSyncController;
use App\Http\Controllers\Trading\SnaptradePositionsController;
use App\Http\Controllers\Trading\SnaptradePositionsSyncController;
use App\Http\Controllers\Trading\SnaptradeSubscriptionAllocationController;
use App\Http\Controllers\Trading\SnaptradeTradesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\Group\GroupController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\ListingController;
use App\Http\Controllers\Player\PlayerController;
use App\Http\Controllers\Admin\GroupUserController;
use App\Http\Controllers\Admin\UserGroupController;
use App\Http\Controllers\Admin\GroupEntityController;
use App\Http\Controllers\Optimize\OptimizeController;
use App\Http\Controllers\User\UserSettingsController;
use App\Http\Controllers\Player\PerformanceController;
use App\Http\Controllers\Trading\TradingBotController;
use App\Http\Resources\UserAccessibility\UserResource;
use App\Http\Controllers\Google\GoogleOneTapController;
use App\Http\Controllers\Listing\ListingEntityController;
use App\Http\Controllers\SSO\SsoAuthenticationController;
use App\Http\Controllers\Admin\OptimizationLogsController;
use App\Http\Controllers\Admin\Automation\AutomationJobLogController;
use App\Http\Controllers\Darwin\DarwinPortfolioController;
use App\Http\Controllers\Optimize\OptimizeEntityController;
use App\Http\Controllers\Email\SendAllocationEmailController;
use App\Http\Controllers\Darwin\DarwinPortfolioGroupController;
use App\Http\Controllers\AnalysisReport\AnalysisReportController;
use App\Http\Controllers\Darwin\DarwinPortfolioSettingController;
use App\Http\Controllers\Darwin\V5\Optimize\OptimizeV5Controller;
use App\Http\Controllers\Email\User\UserAllocationEmailController;
use App\Http\Controllers\Optimize\OptimizeEntityDetailsController;
use App\Http\Controllers\PlayerAnanlysis\PlayerAnalysisController;
use App\Http\Controllers\Subscription\PlayerSubscriptionController;
use App\Http\Controllers\Subscription\SubscriptionAllocationController;
use App\Http\Controllers\Report\PortfolioAllocationReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Email\User\SendUserAllocationEmailController;
use App\Http\Controllers\Admin\GroupController as AdminGroupController;
use App\Http\Controllers\EfficientFrontier\EfficientFrontierController;
use App\Http\Controllers\Darwin\V5\PlayerAnalysis\FearAndGreedController;
use App\Http\Controllers\Darwin\V5\PlayerAnalysis\RetirementAnalysisController;
use App\Http\Controllers\FileUploadUrl\S3Bucket\S3PreSignedUrlController;
use App\Http\Controllers\Optimize\OptimizeDarwinPortfolioGroupController;
use App\Http\Controllers\Subscription\UserSubscriptionsDetailsController;
use App\Http\Controllers\PlayerGroup\MySubscriptionsAllocationsController;
use App\Http\Controllers\Subscription\UserSubscriptionAllocationController;
use App\Http\Controllers\Darwin\V5\Optimize\ChaosMonkeyAnalysisV5Controller;
use App\Http\Controllers\PlayerGroup\PlayerGroupTickerAllocationsController;
use App\Http\Controllers\Darwin\V5\PlayerAnalysis\AnalysisReportV5Controller;
use App\Http\Controllers\Darwin\V5\PlayerAnalysis\PlayerAnalysisV5Controller;
use App\Http\Controllers\InteractiveBrokerGateway\PlaceUserTradesController;
use App\Http\Controllers\InteractiveBrokerGateway\GenerateAuthTokenController;
use App\Http\Controllers\InteractiveBrokerGateway\ResponseForwarderController;
use App\Http\Controllers\Subscription\User\PlayerSubscriptionEntitiesController;
use App\Http\Controllers\NewsLetterSubscription\NewsLetterSubscriptionController;
use App\Http\Controllers\InteractiveBrokerGateway\Account\IBUserAccountController;
use App\Http\Controllers\InteractiveBrokerGateway\InteractiveBrokerErrorController;
use App\Http\Controllers\PlayerGroup\PlayerGroupAllocationBasedOnPlayersController;
use App\Http\Controllers\InteractiveBrokerGateway\InteractiveBrokerTradesController;
use App\Http\Controllers\InteractiveBrokerGateway\InteractiveBrokerLogsController;
use App\Http\Controllers\InteractiveBrokerGateway\InteractiveBrokerPositionController;
use App\Http\Controllers\Admin\ListingEntityController as AdminListingEntityController;
use App\Http\Controllers\InteractiveBrokerGateway\Connection\ConnectionController;
use App\Http\Controllers\IBGateway\IBConnectionController;
use App\Http\Controllers\IBGateway\IBConnectionShowController;
use App\Http\Controllers\Trading\CustodianController;
use App\Http\Controllers\InteractiveBrokerGateway\IBGatewayLogController;
use App\Http\Controllers\InteractiveBrokerGateway\Connection\IBConnectionStatusController;
use App\Http\Controllers\PlayerSubscription\PlayerUserAllocationBasedOnPlayersController;
use App\Http\Controllers\PlayerSubscription\PlayerSubscriptionTickerAllocationsController;
use App\Http\Controllers\InteractiveBrokerGateway\InteractiveBrokerAccountDetailsController;
use App\Http\Controllers\PlayerSubscription\PlayerSubscriptionAllocationBasedOnPlayersController;
use App\Http\Controllers\PlayerSubscription\PlayerSubscriptionTickerAllocationsIntermediateController;
use App\Http\Controllers\Admin\NewsLetterSubscriptionController as AdminNewsLetterSubscriptionController;
use App\Http\Controllers\Ticker\TickerFieldsController;
use App\Http\Controllers\Admin\PortfolioAllocationReportController as AdminPortfolioAllocationReportController;
use App\Http\Controllers\Darwin\User\DarwinSavedConfigurationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/me', function (Request $request) {
    return UserResource::make($request->user()->load('roles'));
})->middleware('auth:sanctum');

Route::post('/generate-token', [GenerateAuthTokenController::class, 'store']);

Route::post('/news-letter-subscription', NewsLetterSubscriptionController::class);

Route::post('/tickers/fields', TickerFieldsController::class);

Route::post('/efficient-frontier', [EfficientFrontierController::class, 'show']);
Route::post('/player-analysis', [PlayerAnalysisController::class, 'show']);
Route::post('/analysis-report', [AnalysisReportController::class, 'show']);

Route::post('/optimize', OptimizeController::class)->name('execute-optimizer');

Route::get('/optimize', [OptimizeController::class, 'show'])->name('view-optimizer-results');

Route::post('/login/google', GoogleOneTapController::class);


Route::post('/optimize/darwin-v5', OptimizeV5Controller::class)->name('execute-optimizer');
Route::get('/optimize/darwin-v5', [OptimizeV5Controller::class, 'show'])->name('view-optimizer-results');
Route::post('/optimize/darwin-v5/chaos-monkey-analysis', ChaosMonkeyAnalysisV5Controller::class)->name('execute-chaos-monkey');
Route::post('/optimize/darwin-v5/player-analysis', [PlayerAnalysisV5Controller::class, 'show']);
Route::post('/optimize/darwin-v5/analysis-report', [AnalysisReportV5Controller::class, 'show']);

Route::post('/optimize-v2', OptimizeEntityController::class)->middleware('auth:sanctum');

Route::post('/optimize-v2/reports', OptimizeEntityDetailsController::class);

Route::get('/players', [PlayerController::class, 'index']);
Route::get('/players/{id}', [PlayerController::class, 'show']);

Route::get('/player-performance', PerformanceController::class);

Route::get('/users', [AdminUserController::class, 'index']);
Route::get('/users/{user}', [AdminUserController::class, 'show']);

Route::controller(AdminGroupController::class)->group(function () {
    Route::get('/groups', 'index');
    Route::post('/groups', 'store');
    Route::get('/groups/{group}', 'show');
    Route::put('/groups/{group}', 'update');
    Route::delete('/groups/{group}', 'destroy');
});

Route::get('/portfolio-bundle/{group:code}', [GroupController::class, 'show']);
Route::post('/optimize-entity', [OptimizeDarwinPortfolioGroupController::class, 'show']);

Route::controller(GroupEntityController::class)->group(function () {
    Route::get('/group-entities', 'index');
    Route::post('/groups/{group}/entities', 'store');
    Route::get('/group-entities/{groupEntity}', 'show');
});

Route::controller(UserGroupController::class)->group(function () {
    Route::get('/users/{user}/groups', 'index');
    Route::post('/users/{user}/groups', 'store');
});

Route::controller(GroupUserController::class)->group(function () {
    Route::get('/groups/{group}/users', 'index');
    Route::post('/groups/{group}/users', 'store');
});

Route::get('/vendors', [VendorController::class, 'index']);
Route::get('/vendors/{id}/listings', [ListingController::class, 'index']);

Route::get('/listings/{id}/entities', [AdminListingEntityController::class, 'index']);

Route::get('/listing-codes/{code}/entities', [ListingEntityController::class, 'index']);
Route::get('/entities/{id}', [ListingEntityController::class, 'show']);

Route::get('/optimization-logs', [OptimizationLogsController::class, 'index']);
Route::get('/optimization-logs/{optimizationLog}', [OptimizationLogsController::class, 'show']);

Route::get('/automation-job-logs', [AutomationJobLogController::class, 'index']);

Route::get('/news-letter-subscriptions', [AdminNewsLetterSubscriptionController::class, 'index']);
Route::get('/news-letter-subscriptions/{newsLetterSubscription}', [AdminNewsLetterSubscriptionController::class, 'show']);

Route::post('/users/{user}/settings', [UserSettingsController::class, 'store']);

Route::get('/darwin-portfolio-groups', [DarwinPortfolioGroupController::class, 'index']);

Route::get('/darwin-portfolios', [DarwinPortfolioController::class, 'index']);
Route::get('/darwin-portfolios/{id}', [DarwinPortfolioController::class, 'show']);

Route::post('/groups/{group}/generate-current-allocation-report', AdminPortfolioAllocationReportController::class);
Route::get('/generate-current-allocations/{group:code}', PortfolioAllocationReportController::class)
    ->middleware(['auth:sanctum', 'ability:generate-report']);

Route::get('/s3/upload-custom-player-performance', [S3PreSignedUrlController::class, 'show']);

if (config('my-stock-dna.development_route.is_enabled')) {
    $limit = config('my-stock-dna.development_route.request_per_minute');
    Route::middleware("development.route.limit:{$limit},1")->group(function () {
        Route::post('/optimize/darwin-v5-dev', OptimizeV5Controller::class)->name('execute-optimizer');
        Route::post('/optimize/darwin-v5-dev/player-analysis', [PlayerAnalysisV5Controller::class, 'show']);
    });
}

Route::get('/users/{user}/subscriptions', [PlayerSubscriptionController::class, 'index']);
Route::put('/users/{user}/subscriptions', [PlayerSubscriptionController::class, 'update']);
Route::get('users/{user}/subscriptions/{subscription}', [PlayerSubscriptionController::class, 'show']);
Route::delete('/users/{user}/subscriptions', [PlayerSubscriptionController::class, 'destroy']);

Route::post('/users/{user}/player-subscriptions-allocations/level-0', PlayerSubscriptionAllocationBasedOnPlayersController::class);
Route::post('/users/{user}/player-subscriptions-allocations/level-1', PlayerSubscriptionTickerAllocationsIntermediateController::class);
Route::post('/users/{user}/player-subscriptions-allocations/asset-tags', PlayerSubscriptionTickerAllocationsController::class);
Route::post('/users/{user}/player-subscriptions-allocations', PlayerUserAllocationBasedOnPlayersController::class);
Route::post('/users/{user}/send-allocations-email', SendAllocationEmailController::class);

Route::post('/groups/{group}/player-subscriptions-allocations', PlayerGroupAllocationBasedOnPlayersController::class);
Route::post('/player-subscriptions-allocations/asset-tags', PlayerGroupTickerAllocationsController::class);
Route::post('/subscriptions/allocations', MySubscriptionsAllocationsController::class);
Route::post('/allocations-reports/send-email', UserAllocationEmailController::class);

Route::get('/users/{user}/subscription-details', UserSubscriptionsDetailsController::class);

Route::get('/ib-user-accounts/{ibUserAccount}/subscription-allocations', [SubscriptionAllocationController::class, 'index']);
Route::post('/ib-user-accounts/{ibUserAccount}/subscription-allocations', [SubscriptionAllocationController::class, 'store']);
Route::delete('/ib-user-accounts/{ibUserAccount}/subscription-allocations/{subscriptionAllocation}', [SubscriptionAllocationController::class, 'destroy']);

Route::post('/user-subscriptions-allocations', [UserSubscriptionAllocationController::class, 'update']);
Route::post('/users/{user}/subscriptions/store-allocations', OptimizeUserSubscriptionsController::class);

Route::get('/subscriptions-entities', [PlayerSubscriptionEntitiesController::class, 'index']);

Route::post('/fear-greed-analysis', [FearAndGreedController::class, 'show']);
Route::post('/retirement-analysis', [RetirementAnalysisController::class, 'show']);

Route::middleware('auth:sanctum')->prefix('ib-gateway/trading-bots')->group(function () {
    Route::post('/start', [TradingBotController::class, 'start']);
    Route::post('/stop', [TradingBotController::class, 'stop']);
    Route::get('/status', [TradingBotController::class, 'status']);
    Route::get('/list', [TradingBotController::class, 'list']);
    Route::get('/health', [TradingBotController::class, 'health']);

    // Admin routes
    Route::get('/list-all', [TradingBotController::class, 'listAll']);
    Route::get('/sessions', [IBConnectionController::class, 'index']);
    Route::post('/sessions/bulk-stop', [TradingBotController::class, 'bulkStopSessions']);
    Route::post('/sessions/{id}/stop', [TradingBotController::class, 'stopSession']);
    Route::post('/tasks/bulk-stop', [TradingBotController::class, 'bulkStopByTaskIds']);
    Route::post('/tasks/{taskId}/stop', [TradingBotController::class, 'stopByTaskId']);
});

Route::get('/custodians', CustodianController::class);
Route::post('/interactive-broker-errors', InteractiveBrokerErrorController::class);
Route::post('/connection-status', IBConnectionStatusController::class);
Route::post('/ib-gateway/logs', IBGatewayLogController::class);
Route::get('/ib-users/{user}/connections', [ConnectionController::class, 'index']);
Route::get('/ib-users/{user}/connections/{connection}', [ConnectionController::class, 'show']);
Route::get('/ib-users/{user}/connections/{connection}/ib-connection', IBConnectionShowController::class);
Route::put('/ib-users/{user}/connections/{connection}', [ConnectionController::class, 'update']);
Route::delete('/ib-users/{user}/connections/{connection}', [ConnectionController::class, 'destroy']);

// IB connection-scoped endpoints
Route::prefix('/ib-users/{user}/connections/{connection}')->group(function () {
    Route::get('/accounts', IBUserAccountController::class);
    Route::get('/ib-logs', InteractiveBrokerLogsController::class);
    Route::prefix('/accounts/{account}')->group(function () {
        Route::get('/account-details', InteractiveBrokerAccountDetailsController::class);
        Route::get('/positions', InteractiveBrokerPositionController::class);
        Route::get('/trades', InteractiveBrokerTradesController::class);
        Route::post('/place-trades', PlaceUserTradesController::class);
    });
});

Route::prefix('/snaptrade-users/{user}')->group(function () {
    Route::post('/connections', SnaptradeConnectionController::class);
    Route::post('/connections/callback', SnaptradeConnectionCallbackController::class);

    Route::prefix('/connections/{connection}')->group(function () {
        Route::get('/account', SnaptradeAccountController::class);
        Route::get('/account-details', SnaptradeAccountDetailsController::class);
        Route::post('/account-details/sync', SnaptradeAccountDetailsSyncController::class);
        Route::get('/positions', SnaptradePositionsController::class);
        Route::post('/positions/sync', SnaptradePositionsSyncController::class);
        Route::get('/orders', SnaptradeOrdersController::class);
        Route::post('/orders/sync', SnaptradeOrdersSyncController::class);
        Route::post('/place-trades', SnaptradeTradesController::class);

        Route::get('/allocations', [SnaptradeSubscriptionAllocationController::class, 'index']);
        Route::post('/allocations', [SnaptradeSubscriptionAllocationController::class, 'store']);
        Route::delete('/allocations/{allocation}', [SnaptradeSubscriptionAllocationController::class, 'destroy']);
    });
});

// common endpoint to receive broadcast value from ib gateway
Route::post('/ib-gateway-response', ResponseForwarderController::class);

Route::get('/darwin-saved-configurations', [DarwinSavedConfigurationController::class, 'index']);
Route::get('/darwin-saved-configurations/{savedConfiguration}', [DarwinSavedConfigurationController::class, 'show']);
Route::post('/darwin-saved-configurations', [DarwinSavedConfigurationController::class, 'store']);
Route::patch('/darwin-saved-configurations/{savedConfiguration}', [DarwinSavedConfigurationController::class, 'update']);
Route::delete('/darwin-saved-configurations/{savedConfiguration}', [DarwinSavedConfigurationController::class, 'destroy']);

Route::get('/darwin-saved-optimization/saved-configurations/{savedConfiguration}', [DarwinSavedOptimizationController::class, 'index']);

//Third party access.
Route::post('/bundles/{group:code}/allocations', PlayerGroupAllocationBasedOnPlayersController::class)
    ->middleware(['auth:sanctum', 'abilities:generate-allocations'])
    ->name('generate-allocations');

Route::post('/sso/authenticate', SsoAuthenticationController::class);
