<?php

namespace App\Livewire;

use App\Events\BoardUpdated;
use App\Models\ClassSession;
use App\Models\Participant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Join a class')]
class JoinPage extends Component
{
    #[Validate('required|string|max:40')]
    public string $name = '';

    #[Validate('required|digits:4')]
    public string $code = '';

    public function join(): void
    {
        $this->validate();

        $session = ClassSession::query()
            ->where('join_code', $this->code)
            ->where('is_active', true)
            ->first();

        if ($session === null) {
            $this->addError('code', 'That code is not an open classroom.');

            return;
        }

        $participant = $session->addParticipant($this->name);
        Participant::remember($session->join_code, $participant->token);
        broadcast(new BoardUpdated($session->join_code));

        $this->redirect(route('session.show', $session->join_code));
    }

    public function render()
    {
        return view('livewire.join-page');
    }
}
