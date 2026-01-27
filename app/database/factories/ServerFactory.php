<?php

namespace Database\Factories;

use App\Enums\MembershipState;
use App\Models\Cluster;
use App\Models\Server;
use App\Models\SshKey;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ServerFactory extends Factory
{
    protected $model = Server::class;

    public function definition(): array
    {
        return [
            'machine_id' => Str::random(32),
            'cluster_id' => Cluster::factory(),
            'name' => $this->faker->word(),
            'public_ip' => $this->faker->ipv4(),
            'management_ip' => $this->faker->ipv4(),
            'subnet' => $this->faker->ipv4().'/24',
            'status' => MembershipState::Up,
            'ssh_key_id' => null,
            'ssh_user' => 'root',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }

    public function withSshKey(?SshKey $sshKey = null): static
    {
        return $this->state(fn (array $attributes) => [
            'ssh_key_id' => $sshKey?->id ?? SshKey::factory(),
        ]);
    }
}
