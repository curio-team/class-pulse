<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Inloggen')]
class TeacherLogin extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public function login(): void
    {
        $this->validate();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            $this->addError('email', 'Die gegevens horen niet bij een docentenaccount.');

            return;
        }

        session()->regenerate();

        $this->redirect(route('teacher.home'));
    }

    public function render()
    {
        return view('livewire.teacher-login');
    }
}
