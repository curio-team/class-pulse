<?php

namespace App\Models;

use App\Enums\ParticipantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'title', 'join_code', 'is_active'])]
class ClassSession extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ClassSession $session): void {
            if (blank($session->join_code)) {
                $session->join_code = static::uniqueCode();
            }
        });
    }

    public static function uniqueCode(): string
    {
        do {
            $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::query()->where('join_code', $code)->exists());

        return $code;
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function addParticipant(string $name): Participant
    {
        return $this->participants()->create([
            'name' => trim($name),
            'token' => Str::random(48),
            'status' => ParticipantStatus::Working,
            'needs_help' => false,
            'last_seen_at' => now(),
        ]);
    }

    public function resetRoom(): void
    {
        $this->participants()->get()->each->clearScreenshot();

        $this->participants()->update([
            'status' => ParticipantStatus::Working->value,
            'needs_help' => false,
            'help_requested_at' => null,
        ]);
    }
}
