<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteSearchController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\WordController;
use App\Services\ExportWords;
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

    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
    Route::get('profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::post('profile/photo', [ProfileController::class, 'storePhoto'])->name('profile.photo.store');
    Route::delete('profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::get('profile/export/{language}/{format}', ExportController::class)->name('profile.export')->whereIn('format', ExportWords::FORMATS);

    Route::get('words/duplicate', [WordController::class, 'duplicate'])->name('words.duplicate');
    Route::resource('words', WordController::class)->except('edit')->whereNumber('word');
    Route::post('words/batch', [WordController::class, 'storeMany'])->name('words.batch');
    Route::get('notes/search', NoteSearchController::class)->name('notes.search');
    Route::resource('notes', NoteController::class)->except('edit')->whereNumber('note');
    Route::get('practice', [PracticeController::class, 'index'])->name('practice.index');
    Route::post('practice', [PracticeController::class, 'store'])->name('practice.store');
    Route::get('practice/{round}/tasks/{position}', [PracticeController::class, 'show'])->name('practice.task')->whereNumber(['round', 'position']);
    Route::post('practice/{round}/tasks/{position}', [PracticeController::class, 'answer'])->name('practice.answer')->whereNumber(['round', 'position']);
    Route::get('practice/{round}/results', [PracticeController::class, 'results'])->name('practice.results')->whereNumber('round');
    Route::post('ai/word', [AiController::class, 'word'])->name('ai.word');
    Route::post('ai/picks', [AiController::class, 'picks'])->name('ai.picks');
    Route::resource('tags', TagController::class)->only('index', 'store', 'update', 'destroy')->whereNumber('tag');
});
