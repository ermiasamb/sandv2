<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;
    public function definition(): array { return ['organization_id' => Organization::factory(), 'name' => fake()->company(), 'industry' => 'Beverage', 'status' => 'active']; }
}
