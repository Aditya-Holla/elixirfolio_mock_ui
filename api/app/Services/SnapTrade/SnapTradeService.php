<?php

namespace App\Services\SnapTrade;

use SnapTrade\Client;
use SnapTrade\ApiException;
use Illuminate\Support\Facades\Log;

class SnapTradeService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(
            clientId: config('snaptrade.client_id'),
            consumerKey: config('snaptrade.consumer_key'),
        );
    }

    public function registerUser(string $userId): mixed
    {
        try {
            return $this->client->authentication->registerSnapTradeUser(
                user_id: $userId,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade registerUser failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function deleteUser(string $userId): mixed
    {
        try {
            return $this->client->authentication->deleteSnapTradeUser(
                user_id: $userId,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade deleteUser failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getConnectionPortalUrl(string $userId, string $userSecret, array $options = []): mixed
    {
        try {
            return $this->client->authentication->loginSnapTradeUser(
                user_id: $userId,
                user_secret: $userSecret,
                broker: $options['broker'] ?? SENTINEL_VALUE,
                reconnect: $options['reconnect'] ?? SENTINEL_VALUE,
                connection_type: $options['connection_type'] ?? 'read',
                custom_redirect: $options['redirect_uri'] ?? SENTINEL_VALUE,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade getConnectionPortalUrl failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function listAccounts(string $userId, string $userSecret): mixed
    {
        try {
            return $this->client->accountInformation->listUserAccounts(
                user_id: $userId,
                user_secret: $userSecret,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade listAccounts failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getAccountDetails(string $userId, string $userSecret, string $accountId): mixed
    {
        try {
            return $this->client->accountInformation->getUserAccountDetails(
                user_id: $userId,
                user_secret: $userSecret,
                account_id: $accountId,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade getAccountDetails failed', ['user_id' => $userId, 'account_id' => $accountId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getAccountPositions(string $userId, string $userSecret, string $accountId): mixed
    {
        try {
            return $this->client->accountInformation->getUserAccountPositions(
                user_id: $userId,
                user_secret: $userSecret,
                account_id: $accountId,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade getAccountPositions failed', ['user_id' => $userId, 'account_id' => $accountId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getAccountBalances(string $userId, string $userSecret, string $accountId): mixed
    {
        try {
            return $this->client->accountInformation->getUserAccountBalance(
                user_id: $userId,
                user_secret: $userSecret,
                account_id: $accountId,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade getAccountBalances failed', ['user_id' => $userId, 'account_id' => $accountId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getAccountOrders(string $userId, string $userSecret, string $accountId): mixed
    {
        try {
            return $this->client->accountInformation->getUserAccountOrders(
                user_id: $userId,
                user_secret: $userSecret,
                account_id: $accountId,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade getAccountOrders failed', ['user_id' => $userId, 'account_id' => $accountId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function listConnections(string $userId, string $userSecret): mixed
    {
        try {
            return $this->client->connections->listBrokerageAuthorizations(
                user_id: $userId,
                user_secret: $userSecret,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade listConnections failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function deleteConnection(string $userId, string $userSecret, string $connectionId): mixed
    {
        try {
            return $this->client->connections->deleteConnection(
                connection_id: $connectionId,
                user_id: $userId,
                user_secret: $userSecret,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade deleteConnection failed', ['user_id' => $userId, 'connection_id' => $connectionId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function placeOrder(
        string $userId,
        string $userSecret,
        string $accountId,
        string $action,
        string $ticker,
        float $units,
    ): mixed {
        try {
            return $this->client->trading->placeForceOrder(
                account_id: $accountId,
                action: $action,
                order_type: 'Market',
                time_in_force: 'GTC',
                user_id: $userId,
                user_secret: $userSecret,
                symbol: $ticker,
                units: $units,
            );
        } catch (ApiException $e) {
            Log::error('SnapTrade placeOrder failed', [
                'user_id' => $userId,
                'account_id' => $accountId,
                'symbol' => $ticker,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
