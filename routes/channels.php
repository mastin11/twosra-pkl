<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('dudi.{dudiId}', function ($user, $dudiId) {
    return (int) $user->pembimbingDudi?->dudi_id === (int) $dudiId;
});

Broadcast::channel('guru.{guruId}', function ($user, $guruId) {
    return (int) $user->guru?->id === (int) $guruId;
});
