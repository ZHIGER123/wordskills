<?php

use App\Http\Controllers\OrganizerAuthController;
use App\Http\Controllers\OrganizerEventController;
use App\Http\Controllers\OrganizerManagementController;
use App\Http\Controllers\PublicEventController;
use App\Http\Middleware\OrganizerAuthenticated;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicEventController::class, 'index'])->name('home');
Route::get('/events/{organizerSlug}/{eventSlug}', [PublicEventController::class, 'show'])->name('public.events.show');
Route::get('/login', [OrganizerAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [OrganizerAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
Route::post('/logout', [OrganizerAuthController::class, 'logout'])->name('logout');

Route::middleware(OrganizerAuthenticated::class)->prefix('organizer')->name('organizer.')->group(function () {
    Route::get('/events', [OrganizerEventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [OrganizerEventController::class, 'create'])->name('events.create');
    Route::post('/events', [OrganizerEventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}', [OrganizerEventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/edit', [OrganizerEventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [OrganizerEventController::class, 'update'])->name('events.update');

    Route::get('/events/{event}/tickets/create', [OrganizerManagementController::class, 'createTicket'])->name('tickets.create');
    Route::post('/events/{event}/tickets', [OrganizerManagementController::class, 'storeTicket'])->name('tickets.store');
    Route::get('/events/{event}/tickets/{ticket}/edit', [OrganizerManagementController::class, 'editTicket'])->name('tickets.edit');
    Route::put('/events/{event}/tickets/{ticket}', [OrganizerManagementController::class, 'updateTicket'])->name('tickets.update');

    Route::get('/events/{event}/sessions/create', [OrganizerManagementController::class, 'createSession'])->name('sessions.create');
    Route::post('/events/{event}/sessions', [OrganizerManagementController::class, 'storeSession'])->name('sessions.store');
    Route::get('/events/{event}/sessions/{session}/edit', [OrganizerManagementController::class, 'editSession'])->name('sessions.edit');
    Route::put('/events/{event}/sessions/{session}', [OrganizerManagementController::class, 'updateSession'])->name('sessions.update');

    Route::get('/events/{event}/channels/create', [OrganizerManagementController::class, 'createChannel'])->name('channels.create');
    Route::post('/events/{event}/channels', [OrganizerManagementController::class, 'storeChannel'])->name('channels.store');
    Route::get('/events/{event}/channels/{channel}/edit', [OrganizerManagementController::class, 'editChannel'])->name('channels.edit');
    Route::put('/events/{event}/channels/{channel}', [OrganizerManagementController::class, 'updateChannel'])->name('channels.update');

    Route::get('/events/{event}/rooms/create', [OrganizerManagementController::class, 'createRoom'])->name('rooms.create');
    Route::post('/events/{event}/rooms', [OrganizerManagementController::class, 'storeRoom'])->name('rooms.store');
    Route::get('/events/{event}/rooms/{room}/edit', [OrganizerManagementController::class, 'editRoom'])->name('rooms.edit');
    Route::put('/events/{event}/rooms/{room}', [OrganizerManagementController::class, 'updateRoom'])->name('rooms.update');
    Route::get('/events/{event}/capacity', [OrganizerManagementController::class, 'capacity'])->name('capacity');
});
