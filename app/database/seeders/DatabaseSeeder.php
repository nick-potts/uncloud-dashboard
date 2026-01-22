<?php

namespace Database\Seeders;

use App\Models\Environment;
use App\Models\Project;
use App\Models\Server;
use App\Models\Service;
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
        //
        //        $workspace = Workspace::factory()->create([
        //            'name' => 'Default Workspace',
        //            'api_url' => env('UNCLOUD_API_URL', 'http://127.0.0.1:8081'),
        //            'api_key' => env('UNCLOUD_API_KEY', 'dev-api-key'),
        //        ]);
        //
        //        $workspace->users()->attach($user);
        //
        //        // Create SSH key (use real key if available, otherwise generate dummy)
        $sshKey = $this->createSshKey($user->defaultWorkspace);
        //
        //        // Create a sample project with environments
        //        $project = Project::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'name' => 'My App',
        //        ]);
        //
        //        $prodEnv = Environment::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'project_id' => $project->id,
        //            'name' => 'production',
        //        ]);
        //
        //        $stagingEnv = Environment::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'project_id' => $project->id,
        //            'name' => 'staging',
        //        ]);
        //
        //        // Create services for the project
        //        Service::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'project_id' => $project->id,
        //            'environment_id' => $prodEnv->id,
        //            'name' => 'web',
        //        ]);
        //
        //        Service::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'project_id' => $project->id,
        //            'environment_id' => $prodEnv->id,
        //            'name' => 'worker',
        //        ]);
        //
        //        Service::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'project_id' => $project->id,
        //            'environment_id' => $stagingEnv->id,
        //            'name' => 'web',
        //        ]);
        //
        //        // Create a server
        //        Server::factory()->create([
        //            'workspace_id' => $workspace->id,
        //            'ssh_key_id' => $sshKey->id,
        //            'name' => 'server-1',
        //            'host' => '127.0.0.1',
        //            'ssh_user' => 'root',
        //            'port' => 22,
        //            'cluster_machine_id' => null, // Not provisioned yet
        //        ]);
    }

    private function createSshKey(Workspace $workspace): \App\Models\SshKey
    {
        $sshDir = $_SERVER['HOME'].'/.ssh';
        $keyName = 'hetzner_key';

        // Try to use real SSH key if available
        if (file_exists($sshDir.'/'.$keyName) && file_exists($sshDir.'/'.$keyName.'.pub')) {
            return $workspace->sshKeys()->create([
                'name' => $keyName,
                'public_key' => file_get_contents($sshDir.'/'.$keyName.'.pub'),
                'private_key' => file_get_contents($sshDir.'/'.$keyName),
            ]);
        }

        // Fall back to dummy keys for development
        return $workspace->sshKeys()->create([
            'name' => 'dev_key',
            'public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIDummyKeyForDevelopmentOnly dev@localhost',
            'private_key' => "-----BEGIN OPENSSH PRIVATE KEY-----\ndummy-key-for-development-only\n-----END OPENSSH PRIVATE KEY-----",
        ]);
    }
}
