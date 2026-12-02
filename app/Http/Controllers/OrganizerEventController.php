<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:45'],
            'slug' => ['required', 'regex:/\A[a-z0-9-]+\z/'],
            'date' => ['required', 'date'],
        ], [
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
        ]);
        if ($validator->fails()) return back()->withErrors($validator)->withInput();
        $organizer = $this->organizer($request);
        if ($organizer->events()->where('slug', $request->slug)->exists()) {
            return back()->withInput()->withErrors(['slug' => 'Slug is already used']);
        }
        $event = $organizer->events()->create($validator->validated());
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

    public function update(Request $request, int $event)
    {
        $record = $this->ownedEvent($request, $event);
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:45'],
            'slug' => ['required', 'regex:/\A[a-z0-9-]+\z/'],
            'date' => ['required', 'date'],
        ], [
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
        ]);
        if ($validator->fails()) return back()->withErrors($validator)->withInput();
        if ($this->organizer($request)->events()->where('slug', $request->slug)->where('id', '<>', $event)->exists()) {
            return back()->withInput()->withErrors(['slug' => 'Slug is already used']);
        }
        $record->update($validator->validated());
        return redirect()->route('organizer.events.show', $event)->with('status', 'Event successfully updated');
    }
}
