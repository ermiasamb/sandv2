<?php
namespace App\Filament\Admin\Resources\InvoiceResource\Pages;
use App\Domain\Billing\BillingService;
use App\Domain\DomainException;
use App\Filament\Admin\Resources\InvoiceResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;
    protected function getHeaderActions(): array { return [Action::make('status')->visible(fn () => auth()->user()->can('manage billing'))->schema([Select::make('status')->options(['issued' => 'Issue', 'paid' => 'Mark paid', 'void' => 'Void'])->required()])->action(function (array $data): void { try { app(BillingService::class)->finalize(auth()->user(), $this->getRecord(), $data['status']); Notification::make()->title('Invoice updated')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
}
