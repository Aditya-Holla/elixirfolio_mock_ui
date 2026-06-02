<?php

namespace App\Http\Controllers\Darwin\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Darwin\User\CreateDarwinSavedConfigurationRequest;
use App\Http\Requests\Darwin\User\UpdateDarwinSavedConfigurationRequest;
use App\Http\Requests\Darwin\User\FetchDarwinSavedConfigurationRequest;
use App\Http\Requests\Darwin\User\FetchDarwinSavedConfigurationsRequest;
use App\Http\Resources\Darwin\User\DarwinSavedConfigurationResource;
use App\Models\Darwin\User\DarwinSavedConfiguration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class DarwinSavedConfigurationController extends Controller
{
    public function index(FetchDarwinSavedConfigurationsRequest $request)
    {
        $configurations = QueryBuilder::for(
            DarwinSavedConfiguration::where('user_id', auth()->id())
        )
            ->with('latestDarwinSavedOptimization')
            ->allowedSorts(['name', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 20));

        return DarwinSavedConfigurationResource::collection($configurations);
    }

    public function store(CreateDarwinSavedConfigurationRequest $request)
    {
        try {
            DB::beginTransaction();

            $optimizeDetails = Cache::get($request->input('optimization_id'));

            $savedConfiguration = DarwinSavedConfiguration::create([
                'name' => $request->input('name'),
                'darwin_configuration' => $optimizeDetails['darwin_state'],
                'user_id' => auth()->id(),
            ]);

            $savedConfiguration->darwinSavedOptimizations()->create([
                'darwin_result' => $optimizeDetails,
                'is_manual' => true,
                'optimization_id' => $request->input('optimization_id'),
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(DarwinSavedConfiguration $savedConfiguration, UpdateDarwinSavedConfigurationRequest $request)
    {
        try {
            DB::beginTransaction();

            $optimizationId = $request->input('optimization_id');
            $optimizeDetails = $optimizationId ? Cache::get($optimizationId) : null;

            $savedConfiguration->update([
                'name' => $request->input('name') ?? $savedConfiguration->name,
                'darwin_configuration' => $optimizeDetails['darwin_state'] ?? $savedConfiguration->darwin_configuration,
                'user_id' => auth()->id(),
            ]);

            if ($optimizationId) {
                $latestOptimization = $savedConfiguration->latestDarwinSavedOptimization;

                if ($latestOptimization?->optimization_id !== $optimizationId) {
                    $savedConfiguration->darwinSavedOptimizations()->create([
                        'darwin_result' => $optimizeDetails,
                        'is_manual' => true,
                        'optimization_id' => $optimizationId,
                    ]);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(DarwinSavedConfiguration $savedConfiguration, FetchDarwinSavedConfigurationRequest $request)
    {
        $savedConfiguration->load(['latestDarwinSavedOptimization']);

        return DarwinSavedConfigurationResource::make($savedConfiguration);
    }

    public function destroy(DarwinSavedConfiguration $savedConfiguration)
    {
        if ($savedConfiguration->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $savedConfiguration->delete();

        return response()->noContent();
    }
}
