<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $workspace = Workspace::factory()->create([
            'name' => 'Default Workspace',
        ]);

        $workspace->users()->attach($user);

        $sshDir = $_SERVER['HOME'].'/.ssh';

        $workspace->sshKeys()->create([
            'name' => 'hetzner_key',
            'public_key' => file_get_contents($sshDir.'/hetzner_key.pub'),
            'private_key' => file_get_contents($sshDir.'/hetzner_key'),
        ]);
    }
}
