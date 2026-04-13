<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('restaurants.{restaurantId}.orders', function ($user, $restaurantId) {
    if ($user->isAdmin()) {
        return true;
    }

    return $user->restaurants()->whereKey((int) $restaurantId)->exists();
});

Broadcast::channel('restaurants.{restaurantId}.tables', function ($user, $restaurantId) {
    if ($user->isAdmin()) {
        return true;
    }

    return $user->restaurants()->whereKey((int) $restaurantId)->exists();
});
