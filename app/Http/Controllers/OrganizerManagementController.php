<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\EventTicket;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrganizerManagementController extends Controller
{
    private function event(Request $request, int $id): Event
    {
        return $request->attributes->get('organizer')->events()->whereKey($id)->firstOrFail();
    }

    private function session(Event $event, int $id): EventSession
    {
        return EventSession::whereKey($id)->whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))->firstOrFail();
    }

    private function channel(Event $event, int $id): Channel
    {
        return $event->channels()->whereKey($id)->firstOrFail();
    }

    private function room(Event $event, int $id): Room
    {
        return Room::whereKey($id)->whereHas('channel', fn ($q) => $q->where('event_id', $event->id))->firstOrFail();
    }

    private function form(Request $request, Event $event, string $kind, $item = null)
    {
        return view('organizer.resources.form', [
            'event' => $event,
            'kind' => $kind,
            'item' => $item,
            'channels' => $event->channels()->orderBy('name')->get(),
            'rooms' => Room::whereHas('channel', fn ($q) => $q->where('event_id', $event->id))->with('channel')->orderBy('name')->get(),
            'organizer' => $request->attributes->get('organizer'),
        ]);
    }

    public function createTicket(Request $r, int $event) { return $this->form($r, $this->event($r, $event), 'ticket'); }
    public function editTicket(Request $r, int $event, int $ticket)
    {
        $record = $this->event($r, $event)->tickets()->whereKey($ticket)->firstOrFail();
        return $this->form($r, $this->event($r, $event), 'ticket', $record);
    }
    public function storeTicket(Request $r, int $event) { return $this->saveTicket($r, $this->event($r, $event), null); }
    public function updateTicket(Request $r, int $event, int $ticket)
    {
        $record = $this->event($r, $event)->tickets()->whereKey($ticket)->firstOrFail();
        return $this->saveTicket($r, $this->event($r, $event), $record);
    }
    private function saveTicket(Request $r, Event $event, ?EventTicket $ticket)
    {
        $validator = Validator::make($r->all(), [
            'name' => ['required', 'string', 'max:45'],
            'cost' => ['required', 'numeric', 'min:0'],
            'validity' => ['required', 'in:none,date,amount'],
            'valid_until' => ['nullable', 'required_if:validity,date', 'date'],
            'amount' => ['nullable', 'required_if:validity,amount', 'integer', 'min:1'],
        ]);
        if ($validator->fails()) return back()->withErrors($validator)->withInput();
        $data = $validator->validated();
        $validity = match ($data['validity']) {
            'date' => ['type' => 'date', 'date' => $data['valid_until']],
            'amount' => ['type' => 'amount', 'amount' => (int) $data['amount']],
            default => null,
        };
        if (!$ticket) $ticket = new EventTicket(['event_id' => $event->id]);
        $ticket->fill(['name' => $data['name'], 'cost' => $data['cost'], 'special_validity' => $validity]);
        $ticket->save();
        return redirect()->route('organizer.events.show', $event->id)
            ->with('status', $ticket->wasRecentlyCreated ? 'Ticket successfully created' : 'Ticket successfully updated');
    }

    public function createSession(Request $r, int $event) { return $this->form($r, $this->event($r, $event), 'session'); }
    public function editSession(Request $r, int $event, int $session)
    {
        $record = $this->session($this->event($r, $event), $session);
        return $this->form($r, $this->event($r, $event), 'session', $record);
    }
    public function storeSession(Request $r, int $event) { return $this->saveSession($r, $this->event($r, $event), null); }
    public function updateSession(Request $r, int $event, int $session)
    {
        $record = $this->session($this->event($r, $event), $session);
        return $this->saveSession($r, $this->event($r, $event), $record);
    }
    private function saveSession(Request $r, Event $event, ?EventSession $session)
    {
        $validator = Validator::make($r->all(), [
            'type' => ['required', 'in:talk,workshop'], 'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'], 'room_id' => ['required', 'integer'],
            'cost' => ['nullable', 'numeric', 'min:0'], 'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'], 'description' => ['required', 'string'],
        ]);
        if ($validator->fails()) return back()->withErrors($validator)->withInput();
        $data = $validator->validated();
        $room = Room::whereKey($data['room_id'])->whereHas('channel', fn ($q) => $q->where('event_id', $event->id))->first();
        if (!$room) return back()->withInput()->withErrors(['room_id' => 'Room must belong to this event']);
        $overlap = EventSession::where('room_id', $room->id)
            ->where('start', '<', $data['end'])->where('end', '>', $data['start'])
            ->when($session, fn ($q) => $q->where('id', '<>', $session->id))->exists();
        if ($overlap) return back()->withInput()->withErrors(['room_id' => 'Room already booked during this time']);
        $data['cost'] = $data['cost'] === '' ? null : ($data['cost'] ?? null);
        if (!$session) $session = new EventSession();
        $session->fill($data);
        $session->save();
        return redirect()->route('organizer.events.show', $event->id)
            ->with('status', $session->wasRecentlyCreated ? 'Session successfully created' : 'Session successfully updated');
    }

    public function createChannel(Request $r, int $event) { return $this->form($r, $this->event($r, $event), 'channel'); }
    public function editChannel(Request $r, int $event, int $channel)
    {
        $record = $this->channel($this->event($r, $event), $channel);
        return $this->form($r, $this->event($r, $event), 'channel', $record);
    }
    public function storeChannel(Request $r, int $event) { return $this->saveChannel($r, $this->event($r, $event), null); }
    public function updateChannel(Request $r, int $event, int $channel)
    {
        $record = $this->channel($this->event($r, $event), $channel);
        return $this->saveChannel($r, $this->event($r, $event), $record);
    }
    private function saveChannel(Request $r, Event $event, ?Channel $channel)
    {
        $data = $r->validate(['name' => ['required', 'string', 'max:45']]);
        if (!$channel) $channel = new Channel(['event_id' => $event->id]);
        $channel->name = $data['name'];
        $channel->save();
        return redirect()->route('organizer.events.show', $event->id)
            ->with('status', $channel->wasRecentlyCreated ? 'Channel successfully created' : 'Channel successfully updated');
    }

    public function createRoom(Request $r, int $event) { return $this->form($r, $this->event($r, $event), 'room'); }
    public function editRoom(Request $r, int $event, int $room)
    {
        $record = $this->room($this->event($r, $event), $room);
        return $this->form($r, $this->event($r, $event), 'room', $record);
    }
    public function storeRoom(Request $r, int $event) { return $this->saveRoom($r, $this->event($r, $event), null); }
    public function updateRoom(Request $r, int $event, int $room)
    {
        $record = $this->room($this->event($r, $event), $room);
        return $this->saveRoom($r, $this->event($r, $event), $record);
    }
    private function saveRoom(Request $r, Event $event, ?Room $room)
    {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:45'], 'channel_id' => ['required', 'integer'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);
        if (!$event->channels()->whereKey($data['channel_id'])->exists()) {
            return back()->withInput()->withErrors(['channel_id' => 'Channel must belong to this event']);
        }
        if (!$room) $room = new Room();
        $room->fill($data);
        $room->save();
        return redirect()->route('organizer.events.show', $event->id)
            ->with('status', $room->wasRecentlyCreated ? 'Room successfully created' : 'Room successfully updated');
    }

    public function capacity(Request $r, int $event)
    {
        $record = $this->event($r, $event)->load('channels.rooms.sessions.registrations');
        $rows = [];
        foreach ($record->channels as $channel) {
            foreach ($channel->rooms as $room) {
                foreach ($room->sessions as $session) {
                    $attendees = $session->type === 'workshop' ? $session->registrations->count() : 0;
                    $capacity = (int) ($room->capacity ?? 0);
                    $rows[] = [
                        'label' => $session->title.' — '.$room->name,
                        'attendees' => $attendees,
                        'capacity' => $capacity,
                        'overCapacity' => $attendees > $capacity,
                    ];
                }
            }
        }
        return view('organizer.reports.capacity', [
            'event' => $record, 'chartData' => $rows,
            'organizer' => $r->attributes->get('organizer'),
        ]);
    }
}
