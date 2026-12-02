<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrganizerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_sign_in_and_sign_out(): void
    {
        Organizer::create([
            'name' => 'Test Organizer',
            'slug' => 'test-organizer',
            'email' => 'test-organizer@example.test',
            'password_hash' => Hash::make('test-only-password-17'),
        ]);
        $this->post('/login', ['email' => 'test-organizer@example.test', 'password' => 'test-only-password-17'])
            ->assertRedirect(route('organizer.events.index'));
        $this->get(route('organizer.events.index'))->assertOk()->assertSee('Manage Events');
        $this->post('/logout')->assertRedirect('/login');
        $this->get(route('organizer.events.index'))->assertRedirect('/login');
    }

    public function test_organizer_cannot_read_another_tenant_event(): void
    {
        $owner = Organizer::create(['name' => 'Owner', 'slug' => 'owner', 'email' => 'owner@example.test', 'password_hash' => Hash::make('secret')]);
        $other = Organizer::create(['name' => 'Other', 'slug' => 'other', 'email' => 'other@example.test', 'password_hash' => Hash::make('secret')]);
        $event = Event::create(['organizer_id' => $other->id, 'name' => 'Private event', 'slug' => 'private-event', 'date' => now()->addDays(10)->toDateString()]);

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'secret'])->assertRedirect();
        $this->get(route('organizer.events.show', $event->id))->assertNotFound();
        $this->get(route('organizer.events.index'))->assertDontSee('Private event');
    }
}
