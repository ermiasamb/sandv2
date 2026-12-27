<?php

namespace App\Filament\Portal\Resources\SiteResource\Pages;

use App\Filament\Portal\Resources\SiteResource;
use Filament\Resources\Pages\ListRecords;

class ListSites extends ListRecords
{
    protected static string $resource = SiteResource::class;
    protected static ?string $title = 'Outlets / sites';
}
