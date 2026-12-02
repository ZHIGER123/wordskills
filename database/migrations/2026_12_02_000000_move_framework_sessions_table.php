<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The Laravel starter schema and the WorldSkills dump both call their
        // tables `sessions`. Keep Laravel's storage under a separate name.
        if (Schema::hasTable('sessions')
            && Schema::hasColumn('sessions', 'payload')
            && Schema::hasColumn('sessions', 'last_activity')) {
            if (Schema::hasTable('web_sessions')) {
                throw new RuntimeException('Both Laravel and WorldSkills session tables exist; resolve the existing web_sessions table before migrating.');
            }

            Schema::rename('sessions', 'web_sessions');
        }

        if (! Schema::hasTable('web_sessions')) {
            Schema::create('web_sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('web_sessions') && ! Schema::hasTable('sessions')) {
            Schema::rename('web_sessions', 'sessions');
        }
    }
};
