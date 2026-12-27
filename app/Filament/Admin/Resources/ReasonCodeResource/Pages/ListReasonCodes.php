<?php
namespace App\Filament\Admin\Resources\ReasonCodeResource\Pages;
use App\Filament\Admin\Resources\ReasonCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListReasonCodes extends ListRecords { protected static string $resource = ReasonCodeResource::class; protected function getHeaderActions(): array { return [CreateAction::make()]; } }
