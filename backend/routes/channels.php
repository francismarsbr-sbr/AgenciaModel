<?php

use App\Models\VideoSession;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('video-session.{sessionId}', function ($user, int $sessionId) {
    $session = VideoSession::find($sessionId);
    if (! $session) {
        return false;
    }

    if (! $session->isParticipant($user) && ! $user->isAdmin()) {
        return false;
    }

    return [
        'id' => $user->id,
        'nombre' => $user->nombre,
        'rol' => $user->rol?->slug,
    ];
});
