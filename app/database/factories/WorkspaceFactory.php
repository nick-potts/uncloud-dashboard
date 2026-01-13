<?php

namespace Database\Factories;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class WorkspaceFactory extends Factory
{
    protected $model = Workspace::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'api_key' => Str::random(64),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
