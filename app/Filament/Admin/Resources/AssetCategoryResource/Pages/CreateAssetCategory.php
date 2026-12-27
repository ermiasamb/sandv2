<?php
namespace App\Filament\Admin\Resources\AssetCategoryResource\Pages;
use App\Filament\Admin\Resources\AssetCategoryResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAssetCategory extends CreateRecord { protected static string $resource = AssetCategoryResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
