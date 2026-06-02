<?php

use App\Models\UserAccessibility\GroupUser;
use App\Models\UserAccessibility\GroupEntity;
use App\Services\MirrorTrading\MirrorTrading;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Subscription\PlayerSubscription;

if (!function_exists('isAdmin')) {
    function isAdmin()
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }
        return $user->hasAnyRole(['admin', 'super-admin']);
    }
}

if (!function_exists('isGroupEntityAccessible')) {
    function isGroupEntityAccessible($entityId, $entityType)
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        $userGroups = GroupUser::where('user_id', $user->id)
            ->pluck('group_id');

        return GroupEntity::whereIn('group_id', $userGroups)
            ->where('entity_id', $entityId)
            ->where('entity_type', $entityType)
            ->exists();
    }
}

if (!function_exists('isPlayerSubscriptionAccessible')) {
    function isPlayerSubscriptionAccessible($user)
    {
        $authUser = auth()->user();

        if (!$authUser) {
            return false;
        }

        if ($authUser->id === $user->id) {
            return true;
        }

        if ($authUser->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        return false;
    }
}

if (!function_exists('isGroupBelongsToUser')) {
    function isGroupBelongsToUser($group)
    {
        return GroupUser::where('group_id', $group->id)
            ->where('user_id', auth()->user()?->id)
            ->exists();
    }
}

if (!function_exists('hasUserSubscribed')) {
    function hasUserSubscribed($entityId, $entityType)
    {
        return PlayerSubscription::where('player_id', $entityId)
            ->where('player_type', $entityType)
            ->where('user_id', auth()->user()?->id)
            ->exists();
    }
}

if (!function_exists('isEntityListingAccessible')) {
    function isEntityListingAccessible($entityId, $entityType, $listingId)
    {
        $response = (new MirrorTrading())->get("/entities/permissions", [
            'entity_id' => $entityId,
            'entity_type' => $entityType,
            'listing_id' => $listingId,
        ]);

        return $response['data']['is_accessible']
            ?? hasUserSubscribed($entityId, $entityType);
    }
}

if (!function_exists('ibUser')) {
    function ibUser(): Authenticatable
    {
        return auth()->guard('sanctum')->user();
    }
}
