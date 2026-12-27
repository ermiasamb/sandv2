<?php
namespace App\Filament\Admin\Resources\ConflictResource\Pages;
use App\Domain\DomainException;
use App\Domain\Service\WorkOrders\ConflictService;
use App\Filament\Admin\Resources\ConflictResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
class ViewConflict extends ViewRecord
{
    protected static string $resource = ConflictResource::class;
    protected string $view = 'filament.admin.pages.conflict-detail';
    protected function getHeaderActions(): array { return [Action::make('resolve')->visible(fn () => $this->getRecord()->status === 'open' && auth()->user()->can('resolve conflicts'))->schema([Select::make('action')->options(['cancel_generated' => 'Cancel generated', 'reschedule' => 'Reschedule', 'reassign' => 'Reassign technician', 'keep_both' => 'Keep both', 'dismiss' => 'Dismiss'])->required()->live(), Textarea::make('reason')->required(), DatePicker::make('due_date'), DateTimePicker::make('scheduled_start'), DateTimePicker::make('scheduled_end'), Select::make('technician_id')->options(fn () => User::where('organization_id', auth()->user()->organization_id)->role('technician')->pluck('name', 'id')), DateTimePicker::make('starts_at'), DateTimePicker::make('ends_at'), Toggle::make('confirmed')->label('I confirm keeping both')])->action(function (array $data): void { try { app(ConflictService::class)->resolve(auth()->user(), $this->getRecord(), $data['action'], $data['reason'], $data); Notification::make()->title('Conflict resolved')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
    public function getConflict() { return $this->getRecord()->load(['primary.site.area', 'primary.client', 'primary.serviceType', 'primary.assets.category', 'primary.assets.model', 'primary.assignments.technician', 'primary.histories', 'primary.plan', 'primary.batch', 'secondary.site.area', 'secondary.client', 'secondary.serviceType', 'secondary.assets.category', 'secondary.assets.model', 'secondary.assignments.technician', 'secondary.histories', 'secondary.plan', 'secondary.batch', 'events']); }
}
