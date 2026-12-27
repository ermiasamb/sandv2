<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\Pages;
use App\Filament\Admin\Resources\WorkOrderResource;
use Filament\Resources\Pages\ListRecords;
class ListWorkOrders extends ListRecords { protected static string $resource = WorkOrderResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
