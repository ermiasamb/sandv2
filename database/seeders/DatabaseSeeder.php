<?php

namespace Database\Seeders;

use App\Domain\Identity\Roles;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\Client;
use App\Models\ClientArea;
use App\Models\Organization;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $organization = Organization::firstOrCreate(['name' => 'Field Service Operations'], ['timezone' => 'Africa/Addis_Ababa', 'settings' => ['generation_lead_days' => null], 'is_active' => true]);
        $admin = User::firstOrCreate(['email' => 'admin@example.test'], ['organization_id' => $organization->id, 'name' => 'Alex Morgan', 'password' => 'password', 'is_active' => true]);
        $admin->assignRole(Roles::ADMIN);

        $client = Client::firstOrCreate(['organization_id' => $organization->id, 'name' => 'Horizon Beverages'], ['industry' => 'Beverage', 'status' => 'active']);
        $area = ClientArea::firstOrCreate(['organization_id' => $organization->id, 'client_id' => $client->id, 'name' => 'Addis Ababa'], ['level' => 1]);
        $site = Site::firstOrCreate(['organization_id' => $organization->id, 'client_id' => $client->id, 'name' => 'Bole Outlet'], ['area_id' => $area->id, 'type' => 'outlet', 'city' => 'Addis Ababa', 'status' => 'active']);
        $manager = User::firstOrCreate(['email' => 'manager@example.test'], ['organization_id' => $organization->id, 'client_id' => $client->id, 'name' => 'Jordan Taylor', 'password' => 'password', 'is_active' => true]);
        $manager->assignRole(Roles::CLIENT_MANAGER);
        $outlet = User::firstOrCreate(['email' => 'outlet@example.test'], ['organization_id' => $organization->id, 'client_id' => $client->id, 'name' => 'Sam Rivers', 'password' => 'password', 'is_active' => true]);
        $outlet->assignRole(Roles::OUTLET_USER); $outlet->sites()->syncWithoutDetaching([$site->id => ['responsibility' => 'outlet_contact']]);

        $category = AssetCategory::firstOrCreate(['organization_id' => $organization->id, 'name' => 'Draft beer equipment'], ['attribute_schema' => [], 'status' => 'active']);
        $model = AssetModel::firstOrCreate(['organization_id' => $organization->id, 'category_id' => $category->id, 'brand' => 'KegTech', 'name' => 'KT-200']);
        Asset::firstOrCreate(['asset_number' => 'AST-0001'], ['organization_id' => $organization->id, 'client_id' => $client->id, 'site_id' => $site->id, 'category_id' => $category->id, 'model_id' => $model->id, 'qr_code' => 'QR-AST-0001', 'name' => 'Draft beer cooler', 'serial_number' => 'DEMO-0001', 'ownership' => 'client', 'status' => 'active', 'is_critical' => true, 'amc_active' => true]);
        $this->call(OperationalSeeder::class);
    }
}
