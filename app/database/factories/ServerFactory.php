<?php

namespace Database\Factories;

use App\Models\Server;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class ServerFactory extends Factory
{
    protected $model = Server::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'host' => $this->faker->word(),
            'ssh_user' => $this->faker->word(),
            'port' => $this->faker->randomNumber(),
            'ssh_private_key' => $this->faker->word(),
            'cluster_machine_id' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'workspace_id' => Workspace::factory(),
        ];
    }
}
