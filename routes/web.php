<?php

use App\Livewire\JoinPage;
use App\Livewire\StudentRoom;
use App\Livewire\TeacherBoard;
use App\Livewire\TeacherHome;
use App\Livewire\TeacherLogin;
use App\Livewire\TeacherRegister;
use Illuminate\Support\Facades\Route;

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
