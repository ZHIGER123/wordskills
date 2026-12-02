<?php

namespace App\Http\Requests\Api;

use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;

class EventRatingRequest extends AuthenticatedAttendeeRequest
{
    private ?Event $eventRecord = null;

    public function authorize(): bool
    {
        if (!$this->authenticateAttendee()) {
            return false;
        }

        $organizer = Organizer::where('slug', $this->route('organizerSlug'))->first();
        $this->eventRecord = $organizer?->events()
            ->where('slug', $this->route('eventSlug'))
            ->first();

        if (!$this->eventRecord) {
            return $this->denyAuthorization('Event not found', 404);
        }

        $registered = Registration::where('attendee_id', $this->attendee->id)
            ->whereHas('ticket', fn ($query) => $query->where('event_id', $this->eventRecord->id))
            ->exists();

        if (!$registered) {
            return $this->denyAuthorization('Registration required', 403);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function eventRecord(): ?Event
    {
        return $this->eventRecord;
    }
}
