<?php
namespace App\Filament\Portal\Resources\ServiceRequestResource\Pages;
use App\Filament\Portal\Resources\ServiceRequestResource;
use Filament\Resources\Pages\ListRecords;
class ListServiceRequests extends ListRecords { protected static string $resource = ServiceRequestResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
