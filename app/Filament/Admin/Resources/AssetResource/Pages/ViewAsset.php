<?php

namespace App\Filament\Admin\Resources\AssetResource\Pages;

use App\Domain\Assets\AssetService;
use App\Domain\DomainException;
use App\Filament\Admin\Resources\AssetResource;
use App\Models\Site;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Builder;

class ViewAsset extends ViewRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('qr')->label('Download QR')->icon('heroicon-o-qr-code')->action(fn () => response(app(AssetService::class)->qrSvg($this->getRecord()), 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="'.$this->getRecord()->asset_number.'.svg"'])),
            Action::make('move')->label('Move asset')->icon('heroicon-o-arrows-right-left')->visible(fn () => auth()->user()->can('manage assets'))->schema([
                Select::make('site_id')->label('Destination outlet')->options(fn () => Site::where('client_id', $this->getRecord()->client_id)->where('organization_id', auth()->user()->organization_id)->pluck('name', 'id'))->searchable()->required(),
                Textarea::make('reason')->required()->maxLength(2000),
            ])->action(function (array $data): void {
                try { app(AssetService::class)->move(auth()->user(), $this->getRecord(), (int) $data['site_id'], $data['reason']); Notification::make()->title('Asset moved')->success()->send(); $this->refreshFormData(['site_id']); }
                catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); }
            }),
        ];
    }
}
