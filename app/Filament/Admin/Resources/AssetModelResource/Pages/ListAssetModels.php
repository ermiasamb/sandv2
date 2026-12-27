<?php
namespace App\Filament\Admin\Resources\AssetModelResource\Pages;
use App\Filament\Admin\Resources\AssetModelResource;
use Filament\Resources\Pages\ListRecords;
class ListAssetModels extends ListRecords { protected static string $resource = AssetModelResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
