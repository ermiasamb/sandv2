<?php
namespace App\Filament\Portal\Resources\ServiceRequestResource\Pages;
use App\Domain\Service\Requests\ServiceRequestService;
use App\Filament\Portal\Resources\ServiceRequestResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
class CreateServiceRequest extends CreateRecord { protected static string $resource = ServiceRequestResource::class; protected function handleRecordCreation(array $data): Model { return app(ServiceRequestService::class)->create(auth()->user(), $data, 'portal'); } }
