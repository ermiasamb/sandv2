<?php
namespace App\Filament\Admin\Resources\SlaRuleResource\Pages;
use App\Filament\Admin\Resources\SlaRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListSlaRules extends ListRecords { protected static string $resource = SlaRuleResource::class; protected function getHeaderActions(): array { return [CreateAction::make()]; } }
