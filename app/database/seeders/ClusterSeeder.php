<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class ClusterSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')]
        );

        $workspace = Workspace::updateOrCreate(
            ['name' => 'Local Cluster'],
            [
                'api_url' => env('UNCLOUD_API_URL', 'http://127.0.0.1:8081'),
                'api_key' => env('UNCLOUD_API_KEY', 'dev-api-key'),
            ]
        );

        $workspace->users()->syncWithoutDetaching($user);
    }
}
