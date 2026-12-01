<?php

namespace App\Models;

use App\Enums\ParticipantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['class_session_id', 'name', 'token', 'status', 'needs_help', 'help_requested_at', 'last_seen_at'])]
class Participant extends Model
{
    public const OFFLINE_AFTER_SECONDS = 35;

    protected function casts(): array
    {
        return [
            'status' => ParticipantStatus::class,
            'needs_help' => 'boolean',
            'help_requested_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    public static function sessionKey(string $code): string
    {
        return 'participant_tokens.'.$code;
    }

    public static function remember(string $code, string $token): void
    {
        session()->put(static::sessionKey($code), $token);
    }

    public static function rememberedToken(string $code): ?string
    {
        $token = session(static::sessionKey($code));

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function isOffline(): bool
    {
        return $this->last_seen_at === null
            || $this->last_seen_at->lt(now()->subSeconds(self::OFFLINE_AFTER_SECONDS));
    }

    public function helpWaitLabel(): string
    {
        if ($this->help_requested_at === null) {
            return 'just now';
        }

        $seconds = (int) abs($this->help_requested_at->diffInSeconds(now()));
        $minutes = intdiv($seconds, 60);
        $remainder = $seconds % 60;

        if ($minutes === 0) {
            return $remainder.' sec';
        }

        return $minutes.' min '.$remainder.' sec';
    }
}
