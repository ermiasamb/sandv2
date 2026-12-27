<?php

namespace Database\Factories;

use App\Models\AssetCategory;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssetCategoryFactory extends Factory
{
    protected $model = AssetCategory::class;
    public function definition(): array { return ['organization_id' => Organization::factory(), 'name' => fake()->unique()->word(), 'attribute_schema' => [], 'status' => 'active']; }
}
