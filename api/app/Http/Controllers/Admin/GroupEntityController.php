<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use App\Models\UserAccessibility\Group;
use App\Models\UserAccessibility\GroupEntity;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Subscription\PlayerSubscriptionService;
use App\Http\Requests\GroupEntity\FetchGroupEntityRequest;
use App\Http\Requests\GroupEntity\FetchGroupEntitiesRequest;
use App\Http\Requests\GroupEntity\UpdateGroupEntitiesRequest;
use App\Http\Resources\UserAccessibility\GroupEntitiesResource;

class GroupEntityController extends Controller
{
    public function index(FetchGroupEntitiesRequest $request)
    {
        $groupEntities = QueryBuilder::for(GroupEntity::class)
            ->paginate(request()->input('per_page', 20));

        return GroupEntitiesResource::collection($groupEntities);
    }

    public function store(Group $group, UpdateGroupEntitiesRequest $request)
    {
        try {
            DB::beginTransaction();
            $groupId = $group->id;
            $entities = $request->input('entities');
            $pivotTable = 'group_entities';
            $updatePlayers = [];

            $existing = DB::table($pivotTable)
                ->where('group_id', $groupId)
                ->get(['entity_id', 'entity_type'])
                ->map(fn($row) => "{$row->entity_type}:{$row->entity_id}")
                ->toArray();

            $new = collect($entities)
                ->map(fn($item) => "{$item['entity_type']}:{$item['entity_id']}")
                ->toArray();

            $toDelete = array_diff($existing, $new);
            $toInsert = array_diff($new, $existing);

            foreach ($toDelete as $item) {
                [$type, $id] = explode(':', $item);
                DB::table($pivotTable)
                    ->where('group_id', $groupId)
                    ->where('entity_id', $id)
                    ->where('entity_type', $type)
                    ->delete();
            }

            foreach ($toInsert as $item) {
                [$type, $id] = explode(':', $item);
                $updatePlayers[] = ['player_id' => $id, 'player_type' => $type];
                DB::table($pivotTable)->insert([
                    'group_id' => $groupId,
                    'entity_id' => $id,
                    'entity_type' => $type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $playerSubscriptionService = new PlayerSubscriptionService();

            $playerSubscriptionService->update($groupId);
            $playerSubscriptionService->updateFrequency($updatePlayers);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Failed to store group entities.' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function show(GroupEntity $groupEntity, FetchGroupEntityRequest $request)
    {
        return GroupEntitiesResource::make($groupEntity);
    }
}
