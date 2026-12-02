<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizerEventRequest;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use Illuminate\Http\Request;

class OrganizerEventController extends Controller
{
    private function organizer(Request $request): Organizer
    {
        return $request->attributes->get('organizer');
    }

    private function ownedEvent(Request $request, int $id): Event
    {
        return $this->organizer($request)->events()->whereKey($id)->firstOrFail();
    }

    public function index(Request $request)
    {
        $events = $this->organizer($request)->events()->orderBy('date')->orderBy('id')->get();
        $counts = Registration::query()
            ->join('event_tickets', 'registrations.ticket_id', '=', 'event_tickets.id')
            ->whereIn('event_tickets.event_id', $events->pluck('id'))
            ->selectRaw('event_tickets.event_id, COUNT(registrations.id) as total')
            ->groupBy('event_tickets.event_id')->pluck('total', 'event_tickets.event_id');
        foreach ($events as $event) {
            $event->registration_count = (int) ($counts[$event->id] ?? 0);
        }
        return view('organizer.events.index', ['events' => $events, 'organizer' => $this->organizer($request)]);
    }

    public function create(Request $request)
    {
        return view('organizer.events.form', ['event' => null, 'organizer' => $this->organizer($request)]);
    }

    public function store(OrganizerEventRequest $request)
    {
        $organizer = $this->organizer($request);
        $event = $organizer->events()->create($request->validated());
        return redirect()->route('organizer.events.show', $event->id)->with('status', 'Event successfully created');
    }

    public function show(Request $request, int $event)
    {
        $record = $this->ownedEvent($request, $event)->load([
            'tickets.registrations', 'channels.rooms.sessions',
        ]);
        return view('organizer.events.show', ['event' => $record, 'organizer' => $this->organizer($request)]);
    }

    public function edit(Request $request, int $event)
    {
        return view('organizer.events.form', [
            'event' => $this->ownedEvent($request, $event),
            'organizer' => $this->organizer($request),
        ]);
    }

    public function update(OrganizerEventRequest $request, int $event)
    {
        $record = $this->ownedEvent($request, $event);
        $record->update($request->validated());
        return redirect()->route('organizer.events.show', $event)->with('status', 'Event successfully updated');
    }
}
