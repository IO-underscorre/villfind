<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| The private channels of broadcast events, and who may listen to each.
| Loaded by BroadcastServiceProvider, which is not registered: Villfind
| broadcasts nothing, so this file is not in use.
|
*/

// A user's own channel, for that user only

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
