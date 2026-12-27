<?php
namespace App\Filament\Admin\Resources\InvoiceResource\Pages;
use App\Domain\Billing\BillingService;
use App\Domain\DomainException;
use App\Filament\Admin\Resources\InvoiceResource;
use App\Models\Client;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;
    protected function getHeaderActions(): array { return [Action::make('invoice')->label('Create invoice')->visible(fn () => auth()->user()->can('manage billing'))->schema([Select::make('client_id')->options(fn () => Client::visibleTo(auth()->user())->pluck('name', 'id'))->searchable()->required()])->action(function (array $data): void { try { $invoice = app(BillingService::class)->invoice(auth()->user(), (int) $data['client_id']); Notification::make()->title($invoice->number.' created')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
}
