<?php
namespace App\Filament\Admin\Resources\ReasonCodeResource\Pages;
use App\Filament\Admin\Resources\ReasonCodeResource;
use Filament\Resources\Pages\CreateRecord;
class CreateReasonCode extends CreateRecord { protected static string $resource = ReasonCodeResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; return $data; } }
