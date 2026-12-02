<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $packedDump = base64_decode(trim(file_get_contents(database_path('sql/db-dump.sql.gz.b64'))), true);
            $dump = $packedDump === false ? false : gzdecode($packedDump);
            if (!is_string($dump)) {
                throw new RuntimeException('The WorldSkills SQL dump could not be decoded.');
            }
            DB::unprepared($dump);
        } else {
            $this->createPortableSchema();
        }

        Schema::create('event_ratings', function (Blueprint $table) {
            $table->id();
            $table->integer('event_id');
            $table->integer('attendee_id');
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
            $table->foreign('attendee_id')->references('id')->on('attendees')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamp('rated_at');
            $table->unique(['event_id', 'attendee_id']);
            $table->index(['event_id', 'rated_at']);
        });

        Schema::create('session_ratings', function (Blueprint $table) {
            $table->id();
            $table->integer('session_id');
            $table->integer('attendee_id');
            $table->foreign('session_id')->references('id')->on('sessions')->cascadeOnDelete();
            $table->foreign('attendee_id')->references('id')->on('attendees')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->timestamp('rated_at');
            $table->unique(['session_id', 'attendee_id']);
            $table->index(['session_id', 'rated_at']);
        });

        if (Schema::hasTable('organizers')) {
            $this->setDemoPasswords();
        }
    }

    private function createPortableSchema(): void
    {
        Schema::create('attendees', function (Blueprint $table) {
            $table->id();
            $table->string('firstname', 45);
            $table->string('lastname', 45);
            $table->string('username', 45)->unique();
            $table->string('email');
            $table->string('registration_code', 6);
            $table->string('login_token')->nullable();
        });
        Schema::create('organizers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 45);
            $table->string('slug', 45)->unique();
            $table->string('email')->unique();
            $table->string('password_hash');
        });
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('organizers')->cascadeOnDelete();
            $table->string('name', 45);
            $table->string('slug', 45);
            $table->date('date');
            $table->unique(['organizer_id', 'slug']);
        });
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name', 45)->nullable();
        });
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->string('name', 45)->nullable();
            $table->integer('capacity')->nullable();
        });
        Schema::create('event_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name', 45)->nullable();
            $table->decimal('cost', 9, 2)->nullable();
            $table->text('special_validity')->nullable();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('speaker', 45)->nullable();
            $table->dateTime('start');
            $table->dateTime('end');
            $table->string('type', 20);
            $table->decimal('cost', 9, 2)->nullable();
            $table->index(['room_id', 'start', 'end']);
        });
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendee_id')->constrained('attendees')->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained('event_tickets')->cascadeOnDelete();
            $table->dateTime('registration_time')->nullable();
            $table->index(['attendee_id', 'ticket_id']);
        });
        Schema::create('session_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('sessions')->cascadeOnDelete();
            $table->unique(['registration_id', 'session_id']);
        });
    }

    private function setDemoPasswords(): void
    {
        DB::table('organizers')->where('id', 1)->update([
            'email' => 'demo1@worldskills.org',
            'password_hash' => Hash::make('demopass1'),
        ]);
        DB::table('organizers')->where('id', 2)->update([
            'email' => 'demo2@worldskills.org',
            'password_hash' => Hash::make('demopass2'),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ratings');
        Schema::dropIfExists('event_ratings');
        foreach (['session_registrations', 'registrations', 'sessions', 'rooms', 'event_tickets', 'channels', 'events', 'organizers', 'attendees'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
