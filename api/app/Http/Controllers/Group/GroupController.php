<?php

namespace App\Http\Controllers\Group;

use App\Enums\PartnerCode;
use App\Http\Controllers\Controller;
use App\Models\UserAccessibility\Group;
use App\Http\Requests\Group\FetchGroupRequest;
use App\Services\Group\GroupEntitiesFieldService;
use App\Http\Resources\UserAccessibility\GroupResource;

class GroupController extends Controller
{
    public function show(Group $group, FetchGroupRequest $request)
    {
        $groupEntitiesService = new GroupEntitiesFieldService();
        $allUpdatedEntities = $group->groupEntities()
            ->get()
            ->groupBy('entity_type')
            ->filter(function ($entities) {
                return $entities->isNotEmpty();
            })
            ->flatMap(function ($entities, $entityType) use ($groupEntitiesService) {
                $entitiesMap = $entities->keyBy('entity_id');

                if ($entityType === PartnerCode::DARWIN_PORTFOLIO_GROUP->value) {
                    $playersWithFields = $groupEntitiesService->getDarwinPortfolioPlayersWithFields($entitiesMap, $entityType);
                }

                if ($entityType === PartnerCode::PORTFOLIO->value || $entityType === PartnerCode::SIGNAL_ACCOUNT->value) {
                    $playersWithFields = $groupEntitiesService->getMtePlayersWithFields($entities, $entityType);
                }

                return $groupEntitiesService->formatEntitiesFields($playersWithFields, $entitiesMap);
            })
            ->values()
            ->all();

        $group->setAttribute('group_entities', $allUpdatedEntities);

        return GroupResource::make($group);
    }
}
