<?php

namespace App\Http\Requests\Api;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Organizer;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class AttendeeRegistrationRequest extends AuthenticatedAttendeeRequest
{
    private ?Event $eventRecord = null;
    private bool $invalidSessionSelection = false;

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

        return true;
    }

    public function rules(): array
    {
        return [
            'ticket_id' => ['required', 'integer'],
            'session_ids' => ['sometimes', 'array'],
            'session_ids.*' => ['integer', 'distinct'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $sessionIds = array_map('intval', $this->input('session_ids', []));
            if (!$sessionIds) {
                return;
            }

            $validCount = EventSession::whereIn('id', $sessionIds)
                ->whereHas('room.channel', fn ($query) => $query->where('event_id', $this->eventRecord->id))
                ->count();

            if ($validCount !== count($sessionIds)) {
                $this->invalidSessionSelection = true;
                $validator->errors()->add('session_ids', 'Invalid session selection');
            }
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = $this->invalidSessionSelection
            ? 'Invalid session selection'
            : 'Invalid registration data';

        throw new HttpResponseException(response()->json(['message' => $message], 422));
    }

    public function eventRecord(): ?Event
    {
        return $this->eventRecord;
    }
}
