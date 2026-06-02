<?php

namespace App\Http\Controllers\Email;

use Exception;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Services\Allocation\V2\AllocationEmailService;
use App\Http\Requests\Email\SendAllocationEmailRequest;

class SendAllocationEmailController extends Controller
{
    public function __invoke(User $user, SendAllocationEmailRequest $request)
    {
        try {
            $service = new AllocationEmailService(realTime: true);

            $service->processAllocations($user, $request->input('players', []));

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

            $emails = $request->input('emails', []);

            if (empty($emails)) {
                $emails = [$user->email];
            }

            $service->sendEmail(
                headers: $headers,
                recipientEmails: $emails,
                recipientName: $user->name
            );

            return response()->json(["message" => "Email queued successfully"], 200);
        } catch (Exception $e) {
            return response()->json(["message" => "Failed to send email:" . $e->getMessage()], 500);
        }
    }
}
