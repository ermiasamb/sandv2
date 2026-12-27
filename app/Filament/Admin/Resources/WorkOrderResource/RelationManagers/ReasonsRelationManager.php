<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\RelationManagers;
use App\Domain\DomainException;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Models\ReasonCode;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class ReasonsRelationManager extends RelationManager
{
    protected static string $relationship = 'reasons';
    public function table(Table $table): Table { return $table->columns([TextColumn::make('type')->badge(), TextColumn::make('reasonCode.label'), TextColumn::make('notes')->wrap()])->headerActions([Action::make('add')->schema([Select::make('type')->options(['request' => 'Request', 'failure' => 'Failure', 'cancellation' => 'Cancellation', 'hold' => 'Hold'])->required(), Select::make('reason_code_id')->options(fn () => ReasonCode::visibleTo(auth()->user())->where('is_active', true)->pluck('label', 'id')), Textarea::make('notes')->required()])->action(function (array $data): void { try { app(WorkOrderService::class)->addReason(auth()->user(), $this->getOwnerRecord(), $data); Notification::make()->title('Reason recorded')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]); }
}
