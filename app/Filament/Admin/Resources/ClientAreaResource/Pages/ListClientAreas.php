<?php
namespace App\Filament\Admin\Resources\ClientAreaResource\Pages;
use App\Filament\Admin\Resources\ClientAreaResource;
use Filament\Resources\Pages\ListRecords;
class ListClientAreas extends ListRecords { protected static string $resource = ClientAreaResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
