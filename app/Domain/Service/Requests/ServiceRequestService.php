<?php

namespace App\Domain\Service\Requests;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\DomainException;
use App\Domain\Identity\ScopeGuard;
use App\Models\Asset;
use App\Models\ServiceRequest;
use App\Models\Site;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ServiceRequestService
{
    public function __construct(private RecordAudit $audit) {}

    public function create(User $actor, array $data, string $channel = 'portal'): ServiceRequest
    {
        if (! $actor->can('create service requests') && ! $actor->hasClientAccess()) throw new DomainException('You cannot create service requests.', 403);
        $site = Site::findOrFail($data['site_id']); ScopeGuard::site($actor, $site);
        if (! empty($data['service_type_id']) && ServiceType::whereKey($data['service_type_id'])->where('organization_id', $site->organization_id)->doesntExist()) throw new DomainException('The service type belongs to another organization.', 403);
        $asset = isset($data['asset_id']) ? Asset::findOrFail($data['asset_id']) : null;
        if ($asset) ScopeGuard::asset($actor, $asset, $site);
        if (! in_array($data['priority'] ?? 'normal', ['emergency', 'high', 'normal', 'low'], true)) throw new DomainException('Invalid priority.');

        return DB::transaction(function () use ($actor, $data, $site, $channel): ServiceRequest {
            $request = ServiceRequest::create([
                'organization_id' => $site->organization_id, 'client_id' => $site->client_id, 'site_id' => $site->id,
                'asset_id' => $data['asset_id'] ?? null, 'reporter_id' => $actor->id, 'service_type_id' => $data['service_type_id'] ?? null,
                'request_number' => 'SR-'.date('Y').'-'.strtoupper(substr((string) Str::uuid(), 0, 8)), 'subject' => $data['subject'],
                'description' => $data['description'], 'priority' => $data['priority'] ?? 'normal', 'status' => 'new', 'source_channel' => $channel,
            ]);
            $this->audit->handle($actor, 'service_request.created', $channel, $request, null, $request->getAttributes());
            foreach (User::where('organization_id', $site->organization_id)->whereNull('client_id')->where('is_active', true)->role([\App\Domain\Identity\Roles::ADMIN, \App\Domain\Identity\Roles::DISPATCHER])->get() as $recipient) $recipient->notify(new \App\Notifications\OperationalNotification('New service request', $request->subject, route('filament.admin.resources.service-requests.view', $request->uuid)));
            return $request;
        });
    }
}
