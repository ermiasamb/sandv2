<?php
namespace App\Filament\Admin\Resources\PriceRuleResource\Pages;
use App\Filament\Admin\Resources\PriceRuleResource;
use Filament\Resources\Pages\ListRecords;
class ListPriceRules extends ListRecords { protected static string $resource = PriceRuleResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
