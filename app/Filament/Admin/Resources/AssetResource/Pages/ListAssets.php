<?php

namespace App\Filament\Admin\Resources\AssetResource\Pages;

use App\Filament\Admin\Resources\AssetResource;
use Filament\Resources\Pages\ListRecords;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;
    protected static ?string $title = 'Asset management';
    protected ?string $subheading = 'Register, track and maintain equipment across client locations.';
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
