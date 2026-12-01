<?php

namespace App\Livewire;

use App\Models\ClassSession;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Your classrooms')]
class TeacherHome extends Component
{
    #[Validate('required|string|max:80')]
    public string $title = '';

    public function createSession(): void
    {
        $this->validate();

        $session = ClassSession::query()->create([
            'user_id' => Auth::id(),
            'title' => trim($this->title),
        ]);

        $this->redirect(route('teacher.session', $session->join_code));
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('login'));
    }

    public function render()
    {
        return view('livewire.teacher-home', [
            'sessions' => ClassSession::query()
                ->where('user_id', Auth::id())
                ->withCount('participants')
                ->latest()
                ->get(),
        ]);
    }
}
