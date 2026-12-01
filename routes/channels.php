<?php

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('session.{code}', function (?User $user, string $code) {
    if ($user === null) {
        return false;
    }

    return ClassSession::query()
        ->where('join_code', $code)
        ->where('user_id', $user->id)
        ->exists();
});
