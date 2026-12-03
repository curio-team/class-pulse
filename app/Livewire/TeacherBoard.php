<?php

namespace App\Livewire;

use App\Enums\ParticipantStatus;
use App\Events\BoardUpdated;
use App\Events\RoomUpdated;
use App\Models\ClassSession;
use App\Models\Participant;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Docentenscherm')]
class TeacherBoard extends Component
{
    #[Locked]
    public string $code;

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
            "echo-private:session.{$this->code},.BoardUpdated" => 'refreshBoard',
        ];
    }

    public function resolve(int $participantId): void
    {
        $participant = $this->classSession()->participants()->findOrFail($participantId);
        $participant->update([
            'needs_help' => false,
            'help_requested_at' => null,
        ]);

        $this->notifyRoom();
    }

    public function removeScreenshot(int $participantId): void
    {
        $participant = $this->classSession()->participants()->findOrFail($participantId);
        $participant->clearScreenshot();
        $this->dispatch('screenshot-removed');

        $this->notifyRoom();
    }

    public function resetRoom(): void
    {
        $this->classSession()->resetRoom();
        $this->notifyRoom();
    }

    public function refreshBoard(): void
    {
        // Re-render when a student changes status, asks for help, or heartbeats.
    }

    public function logout(): void
    {
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('login'));
    }

    public function render()
    {
        $session = $this->classSession();
        $participants = $session->participants()->orderBy('name')->get();
        $total = $participants->count();
        $ready = $participants->where('status', ParticipantStatus::Ready)->count();
        $connected = $participants->reject(fn (Participant $participant) => $participant->isOffline())->count();

        return view('livewire.teacher-board', [
            'classSession' => $session,
            'participants' => $participants,
            'helpQueue' => $this->helpQueue($participants),
            'counts' => [
                'ready' => $ready,
                'working' => $participants->where('status', ParticipantStatus::Working)->count(),
                'stuck' => $participants->where('status', ParticipantStatus::Stuck)->count(),
                'questions' => $participants->where('needs_help', true)->count(),
                'total' => $total,
                'connected' => $connected,
                'percent' => $total === 0 ? 0 : (int) round(($ready / $total) * 100),
            ],
        ]);
    }

    protected function classSession(): ClassSession
    {
        $session = ClassSession::query()->where('join_code', $this->code)->firstOrFail();

        abort_unless($session->user_id === auth()->id(), 403);

        return $session;
    }

    /**
     * @param  Collection<int, Participant>  $participants
     * @return Collection<int, Participant>
     */
    protected function helpQueue(Collection $participants): Collection
    {
        return $participants
            ->filter(fn (Participant $participant) => $participant->needs_help)
            ->sortBy(fn (Participant $participant) => $participant->help_requested_at?->getTimestamp() ?? PHP_INT_MAX)
            ->values();
    }

    protected function notifyRoom(): void
    {
        broadcast(new BoardUpdated($this->code));
        broadcast(new RoomUpdated($this->code));
    }
}
