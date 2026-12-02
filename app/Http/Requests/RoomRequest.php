<?php

namespace App\Http\Requests;

use App\Models\Channel;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:45'],
            'channel_id' => ['required', 'integer'],
            'capacity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $channelBelongsToEvent = Channel::whereKey($this->input('channel_id'))
                ->where('event_id', (int) $this->route('event'))
                ->exists();

            if (!$channelBelongsToEvent) {
                $validator->errors()->add('channel_id', 'Channel must belong to this event');
            }
        });
    }
}
