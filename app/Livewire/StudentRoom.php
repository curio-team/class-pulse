<?php

namespace App\Livewire;

use App\Enums\ParticipantStatus;
use App\Events\BoardUpdated;
use App\Models\ClassSession;
use App\Models\Participant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('ClassPulse')]
class StudentRoom extends Component
{
    use WithFileUploads;
    #[Locked]
    public string $code;

    #[Validate('required|string|max:40')]
    public string $name = '';

    public ?TemporaryUploadedFile $screenshot = null;

    public function mount(string $code): void
    {
        $this->code = $code;

        $this->classSession();
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return [
            "echo:classroom.{$this->code},.RoomUpdated" => 'refreshRoom',
        ];
    }

    public function join(): void
    {
        $this->validate();

        $participant = $this->classSession()->addParticipant($this->name);
        Participant::remember($this->code, $participant->token);
        broadcast(new BoardUpdated($this->code));
    }

    public function setStatus(string $status): void
    {
        abort_unless(in_array($status, array_column(ParticipantStatus::cases(), 'value'), true), 422);

        $participant = $this->participant();
        $participant->update([
            'status' => ParticipantStatus::from($status),
            'last_seen_at' => now(),
        ]);

        broadcast(new BoardUpdated($this->code));
    }

    public function toggleQuestion(): void
    {
        $participant = $this->participant();
        $needsHelp = ! $participant->needs_help;

        $participant->update([
            'needs_help' => $needsHelp,
            'help_requested_at' => $needsHelp ? now() : null,
            'last_seen_at' => now(),
        ]);

        broadcast(new BoardUpdated($this->code));
    }

    public function heartbeat(): void
    {
        $participant = $this->currentParticipant();

        if ($participant === null) {
            return;
        }

        $participant->update(['last_seen_at' => now()]);
        broadcast(new BoardUpdated($this->code));
    }

    public function updatedScreenshot(): void
    {
        $this->validate([
            'screenshot' => ['required', 'image', 'max:5120'],
        ]);

        $this->participant()->storeScreenshot($this->screenshot);
        $this->screenshot = null;

        broadcast(new BoardUpdated($this->code));
    }

    public function clearScreenshot(): void
    {
        $this->participant()->clearScreenshot();

        broadcast(new BoardUpdated($this->code));
    }

    public function refreshRoom(): void
    {
        // Re-render from the database after a teacher reset or resolved question.
    }

    public function render()
    {
        return view('livewire.student-room', [
            'classSession' => $this->classSession(),
            'participant' => $this->currentParticipant(),
        ]);
    }

    protected function classSession(): ClassSession
    {
        return ClassSession::query()
            ->where('join_code', $this->code)
            ->where('is_active', true)
            ->firstOrFail();
    }

    protected function currentParticipant(): ?Participant
    {
        $token = Participant::rememberedToken($this->code);

        if ($token === null) {
            return null;
        }

        return Participant::query()
            ->where('token', $token)
            ->where('class_session_id', $this->classSession()->id)
            ->first();
    }

    protected function participant(): Participant
    {
        return $this->currentParticipant() ?? abort(403);
    }
}
