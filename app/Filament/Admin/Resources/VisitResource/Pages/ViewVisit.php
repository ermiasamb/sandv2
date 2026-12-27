<?php
namespace App\Filament\Admin\Resources\VisitResource\Pages;
use App\Domain\DomainException;
use App\Domain\Service\Visits\AttachmentService;
use App\Domain\Service\Visits\VisitService;
use App\Filament\Admin\Resources\VisitResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
class ViewVisit extends ViewRecord
{
    protected static string $resource = VisitResource::class;
    protected function getHeaderActions(): array { return [Action::make('checkin')->label('Check in')->visible(fn () => ! $this->getRecord()->checked_in_at)->action(function (): void { try { app(VisitService::class)->checkIn(auth()->user(), $this->getRecord()); Notification::make()->title('Checked in')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } }), Action::make('checkout')->label('Check out')->visible(fn () => $this->getRecord()->checked_in_at && ! $this->getRecord()->checked_out_at)->schema([TextInput::make('outcome'), TextInput::make('signer_name'), Textarea::make('notes')])->action(function (array $data): void { try { app(VisitService::class)->checkOut(auth()->user(), $this->getRecord(), $data); Notification::make()->title('Checked out')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } }), Action::make('evidence')->label('Upload evidence')->schema([Select::make('kind')->options(['before' => 'Before', 'after' => 'After', 'signature' => 'Signature', 'document' => 'Document'])->required(), FileUpload::make('file')->required()->storeFiles(false)])->action(function (array $data): void { try { $file = $data['file'] ?? null; $file = is_array($file) ? reset($file) : $file; if ($file instanceof TemporaryUploadedFile) { $file = new UploadedFile($file->getRealPath(), $file->getClientOriginalName(), $file->getMimeType(), null, true); } if (! $file instanceof UploadedFile) throw new DomainException('Choose a valid file.'); app(AttachmentService::class)->store(auth()->user(), $this->getRecord(), $file, $data['kind']); Notification::make()->title('Evidence uploaded')->success()->send(); } catch (DomainException $e) { Notification::make()->title($e->getMessage())->danger()->send(); } })]; }
}
