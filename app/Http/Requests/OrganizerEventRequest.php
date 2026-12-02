<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganizerEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $organizer = $this->attributes->get('organizer');
        $slugRules = ['required', 'regex:/\A[a-z0-9-]+\z/'];

        if ($organizer) {
            $uniqueSlug = Rule::unique('events', 'slug')->where('organizer_id', $organizer->id);
            if ($eventId = $this->route('event')) {
                $uniqueSlug->ignore($eventId);
            }
            $slugRules[] = $uniqueSlug;
        }

        return [
            'name' => ['required', 'string', 'max:45'],
            'slug' => $slugRules,
            'date' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.unique' => 'Slug is already used',
        ];
    }
}
