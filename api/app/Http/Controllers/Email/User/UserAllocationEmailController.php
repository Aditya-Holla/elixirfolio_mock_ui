<?php

namespace App\Http\Controllers\Email\User;

use Exception;
use App\Http\Controllers\Controller;
use App\Services\Allocation\V2\AllocationEmailService;
use App\Http\Requests\Email\User\UserAllocationEmailRequest;

class UserAllocationEmailController extends Controller
{
    public function __invoke(UserAllocationEmailRequest $request)
    {
        $user = auth()->user();
        $players = $request->input('players', []);
        if (!$players) {
            $players = $user->subscriptions
                ->map(fn($subscription) => ['player_type' => $subscription->player_type, 'player_id' => $subscription->player_id])
                ->toArray();
        }
        if (empty($players)) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscriptions found for this user.',
            ], 400);
        }

        try {
            $service = new AllocationEmailService(
                realTime: $request->input('real_time', true)
            );

            $service->processAllocations($user, $players);

            $headers = [
                [
                    "code" => "player_type",
                    "label" => "entity_type",
                ],
                [
                    "code" => "player_id",
                    "label" => "entity_id",
                ],
                [
                    "code" => "player_name",
                    "label" => "entity_name",
                ],
                [
                    "code" => "allocation_name",
                    "label" => "name",
                ],
                [
                    "code" => "ticker_symbol",
                    "label" => "symbol",
                ],
                [
                    "code" => "scaled_allocation",
                    "label" => "allocation",
                ],
            ];

            $service->sendEmail(
                headers: $headers,
                recipientEmails: $user->email,
                recipientName: $user->name
            );

            return response()->json(["message" => "Email queued successfully"], 200);
        } catch (Exception $e) {
            return response()->json(["message" => "Failed to send email:" . $e->getMessage()], 500);
        }
    }
}
