<?php
namespace Database\Factories;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
class AssetModelFactory extends Factory
{
    protected $model = AssetModel::class;
    public function definition(): array { return ['organization_id' => Organization::factory(), 'category_id' => AssetCategory::factory(), 'brand' => 'Test brand', 'name' => 'Test model']; }
}
