<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('interactive-broker-users.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('interactive-broker-connections.{userId}.{connectionId}', function ($user, $userId, $connectionId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('ib-connection.{userId}.{connectionId}', function ($user, $userId, $connectionId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('snaptrade-connection.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
