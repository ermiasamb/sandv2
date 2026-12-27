<?php

namespace App\Filament\Admin\Resources\AssetResource\Pages;

use App\Domain\Assets\AssetService;
use App\Filament\Admin\Resources\AssetResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;
    protected function handleRecordUpdate(Model $record, array $data): Model { return app(AssetService::class)->save(auth()->user(), $data, $record); }
}
