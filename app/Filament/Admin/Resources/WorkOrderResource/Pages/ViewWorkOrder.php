<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\Pages;
use App\Domain\DomainException;
use App\Domain\Identity\Roles;
use App\Domain\Service\Visits\VisitService;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Domain\Service\WorkOrders\WorkOrderState;
use App\Filament\Admin\Resources\WorkOrderResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
class ViewWorkOrder extends ViewRecord
{
    protected static string $resource = WorkOrderResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Action::make('assign')->label('Assign technician')->visible(fn () => auth()->user()->can('dispatch work orders') && ! $this->getRecord()->dispatch_hold)->schema([Select::make('technician_id')->options(fn () => User::where('organization_id', auth()->user()->organization_id)->whereNull('client_id')->where('is_active', true)->role(Roles::TECHNICIAN)->pluck('name', 'id'))->required(), DateTimePicker::make('starts_at')->required(), DateTimePicker::make('ends_at')->required()])->action(function (array $data): void { try { app(WorkOrderService::class)->assign(auth()->user(), $this->getRecord(), (int) $data['technician_id'], $data['starts_at'], $data['ends_at']); Notification::make()->title('Technician assigned')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } }),
            Action::make('status')->label('Change status')->visible(fn () => auth()->user()->hasStaffAccess())->schema([Select::make('status')->options(fn () => array_combine(WorkOrderState::TRANSITIONS[$this->getRecord()->status] ?? [], WorkOrderState::TRANSITIONS[$this->getRecord()->status] ?? []))->required(), Textarea::make('reason')])->action(function (array $data): void { try { app(WorkOrderService::class)->transition(auth()->user(), $this->getRecord(), $data['status'], $data['reason'] ?? null, 'admin_panel', $this->getRecord()->status); Notification::make()->title('Status updated')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } }),
            Action::make('visit')->label('Create visit')->visible(fn () => auth()->user()->hasStaffAccess())->action(function (): void { try { app(VisitService::class)->create(auth()->user(), $this->getRecord()); Notification::make()->title('Visit created')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } }),
        ];
    }
}
