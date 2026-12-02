<?php

namespace Tests\Feature;

use App\Models\Attendee;
use App\Models\Channel;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendeeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendee_can_login_register_and_read_registration(): void
    {
        $organizer = Organizer::create(['name' => 'Organizer', 'slug' => 'organizer', 'email' => 'organizer@example.test', 'password_hash' => 'unused']);
        $event = Event::create(['organizer_id' => $organizer->id, 'name' => 'Future Summit', 'slug' => 'future-summit', 'date' => now()->addDays(20)->toDateString()]);
        $channel = Channel::create(['event_id' => $event->id, 'name' => 'Main']);
        $room = Room::create(['channel_id' => $channel->id, 'name' => 'Hall', 'capacity' => 50]);
        $session = EventSession::create([
            'room_id' => $room->id, 'title' => 'Workshop', 'description' => 'Hands-on session', 'speaker' => 'Alex',
            'start' => now()->addDays(20)->setTime(10, 0), 'end' => now()->addDays(20)->setTime(11, 0), 'type' => 'workshop', 'cost' => 10,
        ]);
        $ticket = EventTicket::create(['event_id' => $event->id, 'name' => 'General', 'cost' => 25, 'special_validity' => null]);
        Attendee::create(['firstname' => 'Ava', 'lastname' => 'Taylor', 'username' => 'ava.taylor', 'email' => 'ava@example.test', 'registration_code' => 'A1B2C3', 'login_token' => null]);

        $login = $this->postJson('/api/v1/login', ['lastname' => 'Taylor', 'registration_code' => 'A1B2C3'])
            ->assertOk()->assertJsonStructure(['firstname', 'lastname', 'username', 'email', 'token']);
        $token = $login->json('token');
        $this->postJson('/api/v1/organizers/organizer/events/future-summit/registration?token='.$token, [
            'ticket_id' => $ticket->id, 'session_ids' => [$session->id],
        ])->assertOk()->assertExactJson(['message' => 'Registration successful']);
        $this->getJson('/api/v1/registrations?token='.$token)->assertOk()->assertJsonPath('registrations.0.event.slug', 'future-summit');
        $this->postJson('/api/v1/organizers/organizer/events/future-summit/ratings?token='.$token, [
            'rating' => 5, 'comment' => 'Great event',
        ])->assertOk()->assertExactJson(['message' => 'Rating saved']);
        $this->postJson('/api/v1/sessions/'.$session->id.'/ratings?token='.$token, [
            'rating' => 4,
        ])->assertOk()->assertExactJson(['message' => 'Rating saved']);
        $this->postJson('/api/v1/organizers/organizer/events/future-summit/registration?token='.$token, [
            'ticket_id' => $ticket->id,
        ])->assertUnauthorized()->assertExactJson(['message' => 'User already registered']);
        $this->postJson('/api/v1/logout?token='.$token)->assertOk()->assertExactJson(['message' => 'Logout success']);
        $this->getJson('/api/v1/registrations?token='.$token)->assertUnauthorized();
    }

    public function test_invalid_attendee_login_returns_the_specified_error(): void
    {
        $this->postJson('/api/v1/login', ['lastname' => 'Nobody', 'registration_code' => 'wrong'])
            ->assertUnauthorized()->assertExactJson(['message' => 'Invalid login']);
    }
}
