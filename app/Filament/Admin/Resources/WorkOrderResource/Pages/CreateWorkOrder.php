<?php
namespace App\Filament\Admin\Resources\WorkOrderResource\Pages;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Filament\Admin\Resources\WorkOrderResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
class CreateWorkOrder extends CreateRecord
{
    protected static string $resource = WorkOrderResource::class;
    public function mount(): void { parent::mount(); $site = request()->filled('site_uuid') ? \App\Models\Site::visibleTo(auth()->user())->where('uuid', request('site_uuid'))->value('id') : request()->integer('site_id'); $service = request()->filled('service_type_uuid') ? \App\Models\ServiceType::visibleTo(auth()->user())->where('uuid', request('service_type_uuid'))->value('id') : request()->integer('service_type_id'); $assets = request()->filled('asset_uuids') ? \App\Models\Asset::visibleTo(auth()->user())->whereIn('uuid', request('asset_uuids'))->pluck('id')->all() : request()->input('asset_ids', []); $defaults = array_filter(['site_id' => $site ?: null, 'service_type_id' => $service ?: null, 'asset_ids' => $assets, 'service_request_id' => request()->integer('service_request_id') ?: null, 'due_date' => request('due_date')]); if ($defaults) $this->form->fill($defaults); }
    protected function handleRecordCreation(array $data): Model
    {
        if (request()->integer('service_request_id')) $data['service_request_id'] = request()->integer('service_request_id');
        $result = app(WorkOrderService::class)->create(auth()->user(), $data);
        foreach ($result['warnings'] as $warning) Notification::make()->title($warning)->warning()->send();
        return $result['work_order'];
    }
    public function getConflictPreview(): array
    {
        $data = $this->data ?? [];
        if (empty($data['site_id']) || empty($data['service_type_id'])) return [];
        return app(WorkOrderService::class)->preview(auth()->user(), $data)->map(fn ($order) => ['number' => $order->number, 'origin' => $order->origin, 'status' => $order->status, 'due' => $order->due_date?->toDateString()])->all();
    }
    protected function getFooterWidgets(): array { return []; }
    public function getFooter(): ?\Illuminate\Contracts\View\View { return view('filament.admin.pages.work-order-preview', ['matches' => $this->getConflictPreview()]); }
}
