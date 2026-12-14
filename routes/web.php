<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ChatParticipantController;
use App\Http\Controllers\UserSearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('chats/{chat}/messages', [ChatMessageController::class, 'index'])
    ->middleware(['auth'])
    ->name('chats.messages.index');

Route::post('chats/{chat}/messages', [ChatMessageController::class, 'store'])
    ->middleware(['auth'])
    ->name('chats.messages.store');

Route::delete('chats/{chat}/messages/{message}', [ChatMessageController::class, 'destroy'])
    ->middleware(['auth'])
    ->name('chats.messages.destroy');

Route::patch('chats/{chat}/messages/{message}', [ChatMessageController::class, 'update'])
    ->middleware(['auth'])
    ->name('chats.messages.update');

Route::get('chats', [ChatController::class, 'index'])
    ->middleware(['auth'])
    ->name('chats.index');

Route::post('chats', [ChatController::class, 'store'])
    ->middleware(['auth'])
    ->name('chats.store');

Route::patch('chats/{chat}', [ChatController::class, 'update'])
    ->middleware(['auth'])
    ->name('chats.update');

Route::post('chats/private', [ChatController::class, 'storePrivate'])
    ->middleware(['auth'])
    ->name('chats.storePrivate');

Route::get('chats/{chat}/participants', [ChatParticipantController::class, 'index'])
    ->middleware(['auth'])
    ->name('chats.participants.index');

Route::post('chats/{chat}/participants', [ChatParticipantController::class, 'store'])
    ->middleware(['auth'])
    ->name('chats.participants.store');

Route::delete('chats/{chat}/participants/me', [ChatParticipantController::class, 'leave'])
    ->middleware(['auth'])
    ->name('chats.participants.leave');

Route::get('users', [UserSearchController::class, 'index'])
    ->middleware(['auth'])
    ->name('users.search');
