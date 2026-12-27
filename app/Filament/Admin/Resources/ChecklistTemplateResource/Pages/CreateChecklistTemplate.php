<?php
namespace App\Filament\Admin\Resources\ChecklistTemplateResource\Pages;
use App\Filament\Admin\Resources\ChecklistTemplateResource;
use Filament\Resources\Pages\CreateRecord;
class CreateChecklistTemplate extends CreateRecord { protected static string $resource = ChecklistTemplateResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
