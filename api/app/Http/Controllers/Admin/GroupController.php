<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use App\Models\UserAccessibility\Group;
use App\Http\Requests\Admin\Group\EditGroupRequest;
use App\Services\MirrorTrading\MirrorTrading;
use App\Http\Requests\Admin\Group\FetchGroupRequest;
use App\Http\Requests\Admin\Group\CreateGroupRequest;
use App\Http\Requests\Admin\Group\DeleteGroupRequest;
use App\Http\Requests\Admin\Group\FetchGroupsRequest;
use App\Http\Resources\UserAccessibility\GroupResource;

class GroupController extends Controller
{

    public function index(FetchGroupsRequest $request)
    {
        $group = QueryBuilder::for(Group::class)
            ->allowedFilters([
                AllowedFilter::partial('term', 'name'),
            ])
            ->paginate(request()->input('per_page', 20));

        return GroupResource::collection($group);
    }

    public function getEntityWithName($response, $entities)
    {
        return collect($response)->map(function ($data) use ($entities) {
            $entity = $entities[$data['id']];
            return [
                "id" => $entity->id,
                "name" => $data['name'],
                "group_id" => $entity->group_id,
                "entity_type" => $entity->entity_type,
                "entity_id" => $entity->entity_id,
                "created_at" => $entity->created_at,
                "updated_at" => $entity->updated_at
            ];
        })->toArray();
    }

    public function show(Group $group, FetchGroupRequest $request)
    {
        $group->load('users');
        $allUpdatedEntities = $group->groupEntities()
            ->get()
            ->groupBy('entity_type')
            ->filter(function ($entities) {
                return $entities->isNotEmpty();
            })
            ->flatMap(function ($entities, $entityType) {
                $entitiesMap = $entities->keyBy('entity_id');

                $response = (new MirrorTrading())
                    ->post('/players-fields', [
                        'type' => $entityType,
                        'ids' => $entitiesMap->pluck('entity_id')
                    ]);

                return $this->getEntityWithName($response, $entitiesMap);
            })
            ->values()
            ->all();

        $group->setAttribute('group_entities', $allUpdatedEntities);

        return GroupResource::make($group);
    }

    public function store(CreateGroupRequest $request)
    {
        $group = Group::create([
            'code' => $request->input('code'),
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'description' => $request->input('description'),
        ]);

        return new GroupResource($group);
    }

    public function update(Group $group, EditGroupRequest $request)
    {
        $group->update([
            'code' => $request->input('code'),
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'description' => $request->input('description'),
        ]);
    }

    public function destroy(Group $group, DeleteGroupRequest $request)
    {
        $group->delete();
    }
}
