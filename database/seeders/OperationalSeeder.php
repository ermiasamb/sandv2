<?php
namespace Database\Seeders;
use App\Domain\Identity\Roles;
use App\Domain\Service\Visits\VisitService;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Models\Asset;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Client;
use App\Models\Organization;
use App\Models\PriceRule;
use App\Models\ServicePlan;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\User;
use App\Models\Visit;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;
class OperationalSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::where('name', 'Field Service Operations')->first(); if (! $org) return;
        $client = Client::where('organization_id', $org->id)->first(); $site = Site::where('organization_id', $org->id)->first(); $asset = Asset::where('organization_id', $org->id)->first(); $manager = User::where('email', 'manager@example.test')->first(); $admin = User::where('email', 'admin@example.test')->first();
        foreach (['installation' => 'Installation', 'repair' => 'Repair', 'cleaning' => 'Cleaning', 'preventive' => 'Preventive maintenance', 'inspection' => 'Inspection', 'removal' => 'Removal'] as $code => $name) ServiceType::firstOrCreate(['organization_id' => $org->id, 'code' => $code], ['name' => $name, 'matching_group' => in_array($code, ['cleaning', 'preventive'], true) ? 'preventive' : null]);
        $service = ServiceType::where('organization_id', $org->id)->where('code', 'cleaning')->first(); $repair = ServiceType::where('organization_id', $org->id)->where('code', 'repair')->first();
        if ($asset && $service) {
            $template = ChecklistTemplate::firstOrCreate(['organization_id' => $org->id, 'family_key' => 'cleaning', 'version' => 1], ['service_type_id' => $service->id, 'category_id' => $asset->category_id, 'name' => 'Cleaning quality checklist']);
            foreach (['Power and temperature verified' => 1, 'Cleaning completed' => 2] as $label => $sort) if (! $template->items()->get()->contains(fn ($item) => $item->label === $label)) ChecklistItem::create(['checklist_template_id' => $template->id, 'label' => $label, 'input_type' => 'boolean', 'required' => true, 'sort_order' => $sort]);
            PriceRule::firstOrCreate(['organization_id' => $org->id, 'service_type_id' => $service->id, 'client_id' => $client?->id, 'basis' => 'per_asset', 'valid_from' => '2026-01-01'], ['price' => '100.00', 'currency' => 'ETB', 'tax_rate' => '15.000']);
        }
        if ($client && $site && $asset) for ($i = 1; $i <= 26; $i++) { $number = 'AST-'.str_pad((string) (100 + $i), 4, '0', STR_PAD_LEFT); Asset::firstOrCreate(['asset_number' => $number], ['organization_id' => $org->id, 'client_id' => $client->id, 'site_id' => $site->id, 'category_id' => $asset->category_id, 'model_id' => $asset->model_id, 'qr_code' => 'QR-'.$number, 'name' => 'Service cooler '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'serial_number' => 'DEMO-'.$number, 'ownership' => 'client', 'status' => $i % 8 === 0 ? 'maintenance' : 'active', 'is_critical' => $i % 7 === 0, 'amc_active' => true]); }
        if ($client && $site && $service) { $plan = ServicePlan::firstOrCreate(['organization_id' => $org->id, 'client_id' => $client->id, 'site_id' => $site->id, 'service_type_id' => $service->id, 'name' => 'Demo preventive cleaning'], ['interval_count' => 18, 'interval_unit' => 'days', 'next_due_date' => now()->addDays(18), 'generation_lead_days' => 18]); if ($plan->generation_lead_days === null) $plan->update(['generation_lead_days' => 18]); }
        if ($client && $site && $manager && $asset) ServiceRequest::firstOrCreate(['organization_id' => $org->id, 'request_number' => 'SR-DEMO-0001'], ['client_id' => $client->id, 'site_id' => $site->id, 'asset_id' => $asset->id, 'reporter_id' => $manager->id, 'service_type_id' => $service?->id, 'subject' => 'Cooler temperature review', 'description' => 'Please inspect the cooling temperature at the Bole outlet.', 'priority' => 'normal', 'status' => 'new', 'source_channel' => 'portal']);
        if ($client && $site && $asset && $admin && $repair && $service) {
            $technician = User::firstOrCreate(['email' => 'technician@example.test'], ['organization_id' => $org->id, 'name' => 'Taylor Brooks', 'password' => 'password', 'is_active' => true]); $technician->assignRole(Roles::TECHNICIAN);
            if (! WorkOrder::where('organization_id', $org->id)->where('description', 'Demo cooler inspection')->exists()) app(WorkOrderService::class)->create($admin, ['site_id' => $site->id, 'service_type_id' => $repair->id, 'asset_ids' => [$asset->id], 'due_date' => now()->toDateString(), 'priority' => 'high', 'description' => 'Demo cooler inspection']);
            if (! WorkOrder::where('organization_id', $org->id)->where('description', 'Demo duplicate inspection for review')->exists()) app(WorkOrderService::class)->create($admin, ['site_id' => $site->id, 'service_type_id' => $repair->id, 'asset_ids' => [$asset->id], 'due_date' => now()->toDateString(), 'priority' => 'normal', 'description' => 'Demo duplicate inspection for review']);
            $installation = ServiceType::where('organization_id', $org->id)->where('code', 'installation')->first(); if ($installation && ! WorkOrder::where('organization_id', $org->id)->where('description', 'Demo outlet installation')->exists()) app(WorkOrderService::class)->create($admin, ['site_id' => $site->id, 'service_type_id' => $installation->id, 'asset_ids' => [$asset->id], 'due_date' => now()->toDateString(), 'description' => 'Demo outlet installation']);
            if (! WorkOrder::where('organization_id', $org->id)->where('description', 'Demo preventive cleaning visit')->exists()) { $order = app(WorkOrderService::class)->create($admin, ['site_id' => $site->id, 'service_type_id' => $service->id, 'asset_ids' => [$asset->id], 'due_date' => now()->addDays(3)->toDateString(), 'description' => 'Demo preventive cleaning visit'])['work_order']; app(WorkOrderService::class)->assign($admin, $order, $technician->id, now()->addDays(3)->setTime(9, 0)->toDateTimeString(), now()->addDays(3)->setTime(10, 0)->toDateTimeString()); if (! Visit::where('work_order_id', $order->id)->exists()) app(VisitService::class)->create($admin, $order, ['technician_ids' => [$technician->id], 'notes' => 'Demo visit scheduled for preventive cleaning.']); }
        }
    }
}
