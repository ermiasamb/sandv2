<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Client;
use App\Models\Organization;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AssetFactory extends Factory
{
    protected $model = Asset::class;
    public function definition(): array
    {
        $number = 'AST-'.strtoupper(Str::random(8));

        return ['organization_id' => Organization::factory(), 'client_id' => Client::factory(), 'site_id' => Site::factory(), 'category_id' => AssetCategory::factory(), 'asset_number' => $number, 'qr_code' => 'QR-'.$number, 'name' => 'Draft Beer Cooler', 'serial_number' => fake()->numerify('SN-#####'), 'ownership' => 'client', 'status' => 'active', 'attributes' => [], 'duplicate_serial_review' => false, 'is_critical' => false, 'amc_active' => true];
    }
}
