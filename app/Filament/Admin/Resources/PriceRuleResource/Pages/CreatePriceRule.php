<?php
namespace App\Filament\Admin\Resources\PriceRuleResource\Pages;
use App\Filament\Admin\Resources\PriceRuleResource;
use Filament\Resources\Pages\CreateRecord;
class CreatePriceRule extends CreateRecord { protected static string $resource = PriceRuleResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
