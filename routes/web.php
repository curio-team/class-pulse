<?php

use App\Livewire\JoinPage;
use App\Livewire\StudentRoom;
use App\Livewire\TeacherBoard;
use App\Livewire\TeacherHome;
use App\Livewire\TeacherLogin;
use App\Livewire\TeacherRegister;
use App\Models\Participant;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/shots/{filename}', function (string $filename) {
    $participant = Participant::query()->where('screenshot_path', $filename)->firstOrFail();
    $path = 'screenshots/'.$participant->screenshot_path;

    abort_unless(Storage::disk('local')->exists($path), 404);

    return response()->file(Storage::disk('local')->path($path));
})->where('filename', '[A-Za-z0-9]+\.(png|jpe?g|webp|gif)')->name('screenshots.show');

Route::get('/', JoinPage::class)->name('join');
Route::get('/session/{code}', StudentRoom::class)->name('session.show');

Route::middleware('guest')->group(function () {
    Route::get('/teacher/login', TeacherLogin::class)->name('login');
    Route::get('/teacher/register', TeacherRegister::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::get('/teacher', TeacherHome::class)->name('teacher.home');
    Route::get('/teacher/session/{code}', TeacherBoard::class)->name('teacher.session');
});
