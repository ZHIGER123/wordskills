<?php

namespace App\Http\Requests\Api;

use App\Models\Attendee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class AuthenticatedAttendeeRequest extends FormRequest
{
    protected ?Attendee $attendee = null;
    protected string $authorizationFailureMessage = 'This action is unauthorized.';
    protected int $authorizationFailureStatus = 403;

    abstract public function authorize(): bool;

    protected function authenticateAttendee(): bool
    {
        $token = $this->query('token', '');
        $this->attendee = is_scalar($token) && (string) $token !== ''
            ? Attendee::where('login_token', (string) $token)->first()
            : null;

        if (!$this->attendee) {
            return $this->denyAuthorization('User not logged in', 401);
        }

        return true;
    }

    protected function denyAuthorization(string $message, int $status): bool
    {
        $this->authorizationFailureMessage = $message;
        $this->authorizationFailureStatus = $status;

        return false;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            response()->json(
                ['message' => $this->authorizationFailureMessage],
                $this->authorizationFailureStatus
            )
        );
    }

    public function attendeeRecord(): ?Attendee
    {
        return $this->attendee;
    }
}
