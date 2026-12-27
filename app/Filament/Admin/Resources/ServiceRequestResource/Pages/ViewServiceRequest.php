<?php
namespace App\Filament\Admin\Resources\ServiceRequestResource\Pages;
use App\Filament\Admin\Resources\ServiceRequestResource;
use App\Filament\Admin\Resources\WorkOrderResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
class ViewServiceRequest extends ViewRecord
{
    protected static string $resource = ServiceRequestResource::class;
    protected function getHeaderActions(): array { return [Action::make('convert')->label('Create work order')->visible(fn () => $this->getRecord()->status === 'new' && auth()->user()->can('create work orders'))->url(fn () => WorkOrderResource::getUrl('create', ['service_request_id' => $this->getRecord()->id, 'site_id' => $this->getRecord()->site_id, 'service_type_id' => $this->getRecord()->service_type_id, 'asset_ids' => $this->getRecord()->asset_id ? [$this->getRecord()->asset_id] : []]))]; }
}
