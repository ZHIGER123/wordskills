<?php

namespace App\Http\Requests\Api;

use App\Models\EventSession;
use App\Models\Registration;

class SessionRatingRequest extends AuthenticatedAttendeeRequest
{
    private ?EventSession $sessionRecord = null;

    public function authorize(): bool
    {
        if (!$this->authenticateAttendee()) {
            return false;
        }

        $this->sessionRecord = EventSession::find($this->route('session'));
        if (!$this->sessionRecord) {
            return $this->denyAuthorization('Session not found', 404);
        }

        $attended = Registration::where('attendee_id', $this->attendee->id)
            ->whereHas('sessions', fn ($query) => $query->where('sessions.id', $this->sessionRecord->id))
            ->exists();

        if (!$attended) {
            return $this->denyAuthorization('Registration required', 403);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
        ];
    }

    public function sessionRecord(): ?EventSession
    {
        return $this->sessionRecord;
    }
}
