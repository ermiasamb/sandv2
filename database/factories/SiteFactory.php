<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Organization;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

class SiteFactory extends Factory
{
    protected $model = Site::class;
    public function definition(): array
    {
        return ['organization_id' => Organization::factory(), 'client_id' => Client::factory(), 'name' => fake()->company().' Outlet', 'type' => 'outlet', 'city' => 'Addis Ababa', 'status' => 'active'];
    }
}
