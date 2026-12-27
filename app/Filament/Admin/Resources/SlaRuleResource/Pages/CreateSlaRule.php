<?php
namespace App\Filament\Admin\Resources\SlaRuleResource\Pages;
use App\Filament\Admin\Resources\SlaRuleResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSlaRule extends CreateRecord { protected static string $resource = SlaRuleResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
