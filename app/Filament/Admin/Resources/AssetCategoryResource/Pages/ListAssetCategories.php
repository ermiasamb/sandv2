<?php
namespace App\Filament\Admin\Resources\AssetCategoryResource\Pages;
use App\Filament\Admin\Resources\AssetCategoryResource;
use Filament\Resources\Pages\ListRecords;
class ListAssetCategories extends ListRecords { protected static string $resource = AssetCategoryResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
