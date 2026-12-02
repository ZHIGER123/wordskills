<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChannelRequest;
use App\Http\Requests\RoomRequest;
use App\Http\Requests\SessionRequest;
use App\Http\Requests\TicketRequest;
use App\Models\Channel;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\EventTicket;
use App\Models\Room;
use Illuminate\Http\Request;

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
    public function storeTicket(TicketRequest $r, int $event) { return $this->saveTicket($r, $this->event($r, $event), null); }
    public function updateTicket(TicketRequest $r, int $event, int $ticket)
    {
        $record = $this->event($r, $event)->tickets()->whereKey($ticket)->firstOrFail();
        return $this->saveTicket($r, $this->event($r, $event), $record);
    }
    private function saveTicket(TicketRequest $r, Event $event, ?EventTicket $ticket)
    {
        $data = $r->validated();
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
    public function storeSession(SessionRequest $r, int $event) { return $this->saveSession($r, $this->event($r, $event), null); }
    public function updateSession(SessionRequest $r, int $event, int $session)
    {
        $record = $this->session($this->event($r, $event), $session);
        return $this->saveSession($r, $this->event($r, $event), $record);
    }
    private function saveSession(SessionRequest $r, Event $event, ?EventSession $session)
    {
        $data = $r->validated();
        $data['cost'] = $data['cost'] ?? null;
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
    public function storeChannel(ChannelRequest $r, int $event) { return $this->saveChannel($r, $this->event($r, $event), null); }
    public function updateChannel(ChannelRequest $r, int $event, int $channel)
    {
        $record = $this->channel($this->event($r, $event), $channel);
        return $this->saveChannel($r, $this->event($r, $event), $record);
    }
    private function saveChannel(ChannelRequest $r, Event $event, ?Channel $channel)
    {
        $data = $r->validated();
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
    public function storeRoom(RoomRequest $r, int $event) { return $this->saveRoom($r, $this->event($r, $event), null); }
    public function updateRoom(RoomRequest $r, int $event, int $room)
    {
        $record = $this->room($this->event($r, $event), $room);
        return $this->saveRoom($r, $this->event($r, $event), $record);
    }
    private function saveRoom(RoomRequest $r, Event $event, ?Room $room)
    {
        $data = $r->validated();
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
