<?php
namespace App\Filament\Admin\Resources\ClientAreaResource\Pages;
use App\Filament\Admin\Resources\ClientAreaResource;
use App\Models\ClientArea;
use Filament\Resources\Pages\CreateRecord;
class CreateClientArea extends CreateRecord { protected static string $resource = ClientAreaResource::class; protected function mutateFormDataBeforeCreate(array $data): array { $data['organization_id'] = auth()->user()->organization_id; if (! empty($data['parent_id']) && ClientArea::whereKey($data['parent_id'])->where('client_id', $data['client_id'])->doesntExist()) abort(422); return $data; } }
