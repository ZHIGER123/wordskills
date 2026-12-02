<?php

use App\Http\Controllers\AttendeeApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/events', [AttendeeApiController::class, 'events']);
    Route::get('/organizers/{organizerSlug}/events/{eventSlug}', [AttendeeApiController::class, 'showEvent']);
    Route::post('/login', [AttendeeApiController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [AttendeeApiController::class, 'logout']);
    Route::post('/organizers/{organizerSlug}/events/{eventSlug}/registration', [AttendeeApiController::class, 'register']);
    Route::get('/registrations', [AttendeeApiController::class, 'registrations']);
    Route::post('/organizers/{organizerSlug}/events/{eventSlug}/ratings', [AttendeeApiController::class, 'rateEvent']);
    Route::post('/sessions/{session}/ratings', [AttendeeApiController::class, 'rateSession']);
});
