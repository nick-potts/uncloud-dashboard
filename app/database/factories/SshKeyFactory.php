<?php

namespace Database\Factories;

use App\Models\SshKey;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class SshKeyFactory extends Factory
{
    protected $model = SshKey::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => $this->faker->word(),
            'public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIFakePublicKeyData test@example.com',
            'private_key' => "-----BEGIN OPENSSH PRIVATE KEY-----\nfake-private-key-data\n-----END OPENSSH PRIVATE KEY-----",
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
