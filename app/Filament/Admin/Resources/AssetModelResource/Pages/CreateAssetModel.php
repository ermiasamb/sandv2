<?php
namespace App\Filament\Admin\Resources\AssetModelResource\Pages;
use App\Filament\Admin\Resources\AssetModelResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAssetModel extends CreateRecord { protected static string $resource = AssetModelResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
