<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organizer;

class PublicEventController extends Controller
{
    public function index()
    {
        $events = Event::with('organizer')->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')->orderBy('id')->get();
        return view('public.events.index', compact('events'));
    }

    public function show(string $organizerSlug, string $eventSlug)
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        abort_unless($organizer, 404);
        $event = $organizer->events()->where('slug', $eventSlug)
            ->with(['channels.rooms.sessions', 'tickets'])->first();
        abort_unless($event, 404);
        return view('public.events.show', compact('event', 'organizer'));
    }
}
