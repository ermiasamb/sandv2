<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganizationFactory extends Factory
{
    protected $model = Organization::class;
    public function definition(): array { return ['name' => 'Field Service Operations', 'timezone' => 'Africa/Addis_Ababa', 'settings' => [], 'is_active' => true]; }
}
