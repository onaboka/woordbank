<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\WordController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/words');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('words/duplicate', [WordController::class, 'duplicate'])->name('words.duplicate');
    Route::resource('words', WordController::class)->except('edit')->whereNumber('word');
    Route::post('words/batch', [WordController::class, 'storeMany'])->name('words.batch');
    Route::resource('notes', NoteController::class)->except('edit')->whereNumber('note');
    Route::post('ai/word', [AiController::class, 'word'])->name('ai.word');
    Route::post('ai/picks', [AiController::class, 'picks'])->name('ai.picks');
    Route::resource('tags', TagController::class)->only('index', 'store', 'update', 'destroy')->whereNumber('tag');
});
