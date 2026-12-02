<?php

namespace App\Http\Requests;

use App\Models\EventSession;
use App\Models\Room;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'],
            'room_id' => ['required', 'integer'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'description' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $eventId = (int) $this->route('event');
            $data = $validator->validated();
            $room = Room::whereKey($data['room_id'])
                ->whereHas('channel', fn ($query) => $query->where('event_id', $eventId))
                ->first();

            if (!$room) {
                $validator->errors()->add('room_id', 'Room must belong to this event');
                return;
            }

            $overlapQuery = EventSession::where('room_id', $room->id)
                ->where('start', '<', $data['end'])
                ->where('end', '>', $data['start']);
            if ($sessionId = $this->route('session')) {
                $overlapQuery->where('id', '<>', $sessionId);
            }

            if ($overlapQuery->exists()) {
                $validator->errors()->add('room_id', 'Room already booked during this time');
            }
        });
    }
}
