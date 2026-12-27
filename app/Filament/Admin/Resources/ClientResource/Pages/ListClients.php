<?php

namespace App\Filament\Admin\Resources\ClientResource\Pages;

use App\Filament\Admin\Resources\ClientResource;
use Filament\Resources\Pages\ListRecords;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;
    protected static ?string $title = 'Clients';
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
