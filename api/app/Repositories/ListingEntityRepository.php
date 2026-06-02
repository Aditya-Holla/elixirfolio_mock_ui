<?php

namespace App\Repositories;

use Cache;
use Exception;
use App\Enums\PartnerCode;
use App\Services\MirrorTrading\MirrorTrading;
use Symfony\Component\HttpFoundation\Response;

class ListingEntityRepository
{
    public function get($id, PartnerCode $type, array $params = [])
    {
        $entityType = $type->value;
        $entityId = $id;

        $apiEndpoint = $this->getApiEndpoint($entityType, $entityId);
        if (!$apiEndpoint) {
            return response()->json(['message' => 'Invalid entity type'], Response::HTTP_BAD_REQUEST);
        }

        $paramsSuffix = !empty($params) ? ':' . md5(json_encode($params)) : '';
        $cacheKey = "entity:{$entityType}:{$entityId}" . $paramsSuffix;
        $entityData = $this->fetchEntityData($cacheKey, $apiEndpoint, $params);

        if (!is_array($entityData)) {
            return $entityData;
        }

        // Check if user has access to position data
        $hasPositionAccess = $this->checkPositionAccess($entityType, $entityId);
        $entityData['meta']['is_position_accessible'] = $hasPositionAccess;

        // Clear positions if user doesn't have access
        if (!$hasPositionAccess && isset($entityData['meta']['positions'])) {
            $entityData['meta']['positions'] = [];
        }

        return $entityData;
    }

    /**
     * Get the API endpoint for the given entity type and ID
     */
    private function getApiEndpoint(string $entityType, $entityId): ?string
    {
        switch ($entityType) {
            case 'signal-account':
                return "/strategies/{$entityId}";
            case 'portfolio':
                return "/partner-portfolios/{$entityId}";
            default:
                return null;
        }
    }

    /**
     * Fetch entity data from cache or API
     */
    private function fetchEntityData(string $cacheKey, string $apiEndpoint, array $params = [])
    {
        return Cache::remember($cacheKey, 60 * 5, function () use ($apiEndpoint, $params) {
            try {
                return (new MirrorTrading())->get($apiEndpoint, $params);
            } catch (Exception $e) {
                return response()->json(
                    ['message' => 'Failed to fetch entity data.'],
                    $e->getCode() ?: 500
                );
            }
        });
    }

    /**
     * Check if the authenticated user has access to position data
     */
    private function checkPositionAccess(string $entityType, $entityId): bool
    {
        return hasUserSubscribed($entityId, $entityType) || isAdmin();
    }
}
