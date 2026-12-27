<?php

namespace App\Filament\Admin\Resources\AssetResource\Pages;

use App\Domain\Assets\AssetService;
use App\Filament\Admin\Resources\AssetResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAsset extends CreateRecord
{
    protected static string $resource = AssetResource::class;
    protected function handleRecordCreation(array $data): Model { return app(AssetService::class)->save(auth()->user(), $data); }
}
