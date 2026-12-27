<?php
namespace App\Filament\Admin\Resources\ServicePlanResource\Pages;
use App\Filament\Admin\Resources\ServicePlanResource;
use Filament\Resources\Pages\CreateRecord;
class CreateServicePlan extends CreateRecord { protected static string $resource = ServicePlanResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
