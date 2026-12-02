<?php

namespace Database\Seeders;

use App\Models\Organizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class WorldSkillsDemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['id' => 1, 'name' => 'Organizerdemo1', 'slug' => 'demo1', 'email' => 'demo1@worldskills.org', 'password' => 'demopass1'],
            ['id' => 2, 'name' => 'Organizerdemo2', 'slug' => 'demo2', 'email' => 'demo2@worldskills.org', 'password' => 'demopass2'],
        ] as $demo) {
            Organizer::updateOrCreate(
                ['email' => $demo['email']],
                ['name' => $demo['name'], 'slug' => $demo['slug'], 'password_hash' => Hash::make($demo['password'])]
            );
        }
    }
}
