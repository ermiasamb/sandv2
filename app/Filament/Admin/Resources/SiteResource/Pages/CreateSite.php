<?php

namespace App\Filament\Admin\Resources\SiteResource\Pages;

use App\Domain\Identity\ScopeGuard;
use App\Filament\Admin\Resources\SiteResource;
use App\Models\Client;
use App\Models\ClientArea;
use Filament\Resources\Pages\CreateRecord;

class CreateSite extends CreateRecord
{
    protected static string $resource = SiteResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $client = Client::findOrFail($data['client_id']); ScopeGuard::client(auth()->user(), $client);
        if (! empty($data['area_id']) && ClientArea::whereKey($data['area_id'])->where('client_id', $client->id)->doesntExist()) abort(422, 'The area does not belong to the selected client.');
        $data['organization_id'] = auth()->user()->organization_id; return $data;
    }
}
