<?php

namespace App\Http\Controllers;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\EventSession;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\SessionRating;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AttendeeApiController extends Controller
{
    public function events()
    {
        $events = Event::with('organizer')->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')->orderBy('id')->get()->map(fn (Event $event) => $this->eventSummary($event));
        return response()->json(['events' => $events]);
    }

    public function showEvent(string $organizerSlug, string $eventSlug)
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) return response()->json(['message' => 'Organizer not found'], 404);
        $event = $organizer->events()->where('slug', $eventSlug)
            ->with(['channels.rooms.sessions', 'tickets'])->first();
        if (!$event) return response()->json(['message' => 'Event not found'], 404);

        $channels = $event->channels->map(fn ($channel) => [
            'id' => $channel->id,
            'name' => $channel->name,
            'rooms' => $channel->rooms->map(fn ($room) => [
                'id' => $room->id,
                'name' => $room->name,
                'sessions' => $room->sessions->map(fn ($session) => [
                    'id' => $session->id,
                    'title' => $session->title,
                    'description' => $session->description,
                    'speaker' => $session->speaker,
                    'start' => $session->start?->format('Y-m-d H:i:s'),
                    'end' => $session->end?->format('Y-m-d H:i:s'),
                    'type' => $session->type,
                    'cost' => $session->cost === null ? null : (float) $session->cost,
                ])->values(),
            ])->values(),
        ])->values();

        $tickets = $event->tickets->map(fn ($ticket) => [
            'id' => $ticket->id,
            'name' => $ticket->name,
            'description' => $this->ticketDescription($ticket),
            'cost' => $ticket->cost === null ? null : (float) $ticket->cost,
            'available' => $this->ticketAvailable($ticket),
        ])->values();

        return response()->json([
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date?->format('Y-m-d'),
            'channels' => $channels,
            'tickets' => $tickets,
        ]);
    }

    public function login(Request $request)
    {
        $lastname = trim((string) $request->input('lastname', ''));
        $registrationCode = trim((string) $request->input('registration_code', ''));
        if ($lastname === '' || !preg_match('/^[A-Za-z0-9]{6}$/', $registrationCode)) {
            return response()->json(['message' => 'Invalid login'], 401);
        }
        $attendee = Attendee::whereRaw('LOWER(lastname) = ?', [strtolower($lastname)])
            ->whereRaw('UPPER(registration_code) = ?', [strtoupper($registrationCode)])->first();
        if (!$attendee) return response()->json(['message' => 'Invalid login'], 401);

        $token = md5($attendee->username);
        $attendee->forceFill(['login_token' => $token])->save();
        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $token = (string) $request->query('token', '');
        $attendee = $token !== '' ? Attendee::where('login_token', $token)->first() : null;
        if (!$attendee) return response()->json(['message' => 'Invalid token'], 401);
        $attendee->forceFill(['login_token' => null])->save();
        return response()->json(['message' => 'Logout success']);
    }

    public function register(Request $request, string $organizerSlug, string $eventSlug)
    {
        $attendee = $this->attendeeForToken((string) $request->query('token', ''));
        if (!$attendee) return response()->json(['message' => 'User not logged in'], 401);
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        $event = $organizer?->events()->where('slug', $eventSlug)->first();
        if (!$event) return response()->json(['message' => 'Event not found'], 404);

        $validator = Validator::make($request->all(), [
            'ticket_id' => ['required', 'integer'],
            'session_ids' => ['sometimes', 'array'],
            'session_ids.*' => ['integer', 'distinct'],
        ]);
        if ($validator->fails()) return response()->json(['message' => 'Invalid registration data'], 422);
        $data = $validator->validated();
        $sessionIds = array_map('intval', $data['session_ids'] ?? []);
        if ($sessionIds) {
            $validCount = EventSession::whereIn('id', $sessionIds)
                ->whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))->count();
            if ($validCount !== count($sessionIds)) {
                return response()->json(['message' => 'Invalid session selection'], 422);
            }
        }

        return DB::transaction(function () use ($event, $attendee, $data, $sessionIds) {
            $ticket = EventTicket::where('event_id', $event->id)->whereKey($data['ticket_id'])->lockForUpdate()->first();
            if (!$ticket) return response()->json(['message' => 'Ticket is no longer available'], 401);
            $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
                ->whereHas('ticket', fn ($q) => $q->where('event_id', $event->id))->exists();
            if ($alreadyRegistered) return response()->json(['message' => 'User already registered'], 401);
            if (!$this->ticketAvailable($ticket)) {
                return response()->json(['message' => 'Ticket is no longer available'], 401);
            }
            $registration = Registration::create([
                'attendee_id' => $attendee->id,
                'ticket_id' => $ticket->id,
                'registration_time' => now(),
            ]);
            if ($sessionIds) $registration->sessions()->sync($sessionIds);
            return response()->json(['message' => 'Registration successful']);
        });
    }

    public function registrations(Request $request)
    {
        $attendee = $this->attendeeForToken((string) $request->query('token', ''));
        if (!$attendee) return response()->json(['message' => 'User not logged in'], 401);
        $rows = Registration::where('attendee_id', $attendee->id)->with('ticket.event.organizer', 'sessions')
            ->orderBy('id')->get()->map(function (Registration $registration) {
                $event = $registration->ticket->event;
                return [
                    'event' => $this->eventSummary($event),
                    'session_ids' => $registration->sessions->pluck('id')->sort()->values(),
                ];
            });
        return response()->json(['registrations' => $rows]);
    }

    public function rateEvent(Request $request, string $organizerSlug, string $eventSlug)
    {
        $attendee = $this->attendeeForToken((string) $request->query('token', ''));
        if (!$attendee) return response()->json(['message' => 'User not logged in'], 401);
        $event = Organizer::where('slug', $organizerSlug)->first()?->events()->where('slug', $eventSlug)->first();
        if (!$event) return response()->json(['message' => 'Event not found'], 404);
        if (!Registration::where('attendee_id', $attendee->id)->whereHas('ticket', fn ($q) => $q->where('event_id', $event->id))->exists()) {
            return response()->json(['message' => 'Registration required'], 403);
        }
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:5000']]);
        EventRating::updateOrCreate(
            ['event_id' => $event->id, 'attendee_id' => $attendee->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null, 'rated_at' => now()]
        );
        return response()->json(['message' => 'Rating saved']);
    }

    public function rateSession(Request $request, int $session)
    {
        $attendee = $this->attendeeForToken((string) $request->query('token', ''));
        if (!$attendee) return response()->json(['message' => 'User not logged in'], 401);
        $record = EventSession::find($session);
        if (!$record) return response()->json(['message' => 'Session not found'], 404);
        $attended = Registration::where('attendee_id', $attendee->id)
            ->whereHas('sessions', fn ($q) => $q->where('sessions.id', $record->id))->exists();
        if (!$attended) return response()->json(['message' => 'Registration required'], 403);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);
        SessionRating::updateOrCreate(
            ['session_id' => $record->id, 'attendee_id' => $attendee->id],
            ['rating' => $data['rating'], 'rated_at' => now()]
        );
        return response()->json(['message' => 'Rating saved']);
    }

    private function attendeeForToken(string $token): ?Attendee
    {
        return $token === '' ? null : Attendee::where('login_token', $token)->first();
    }

    private function eventSummary(Event $event): array
    {
        $event->loadMissing('organizer');
        return [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date?->format('Y-m-d'),
            'organizer' => [
                'id' => $event->organizer->id,
                'name' => $event->organizer->name,
                'slug' => $event->organizer->slug,
            ],
        ];
    }

    private function ticketValidity(EventTicket $ticket): ?array
    {
        $validity = $ticket->special_validity;
        if (is_string($validity)) $validity = json_decode($validity, true);
        return is_array($validity) ? $validity : null;
    }

    private function ticketAvailable(EventTicket $ticket): bool
    {
        $validity = $this->ticketValidity($ticket);
        if (!$validity) return true;
        if (($validity['type'] ?? null) === 'date') {
            try { return now()->toDateString() <= Carbon::parse($validity['date'])->toDateString(); }
            catch (\Throwable) { return false; }
        }
        if (($validity['type'] ?? null) === 'amount') {
            return $ticket->registrations()->count() < (int) ($validity['amount'] ?? 0);
        }
        return true;
    }

    private function ticketDescription(EventTicket $ticket): ?string
    {
        $validity = $this->ticketValidity($ticket);
        if (!$validity) return null;
        if (($validity['type'] ?? null) === 'date') {
            try { return 'Available until '.Carbon::parse($validity['date'])->format('F j, Y'); }
            catch (\Throwable) { return null; }
        }
        if (($validity['type'] ?? null) === 'amount') return (int) ($validity['amount'] ?? 0).' tickets available';
        return null;
    }
}
